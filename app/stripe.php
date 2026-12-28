<?php
declare(strict_types=1);

const ACCESS_PRICES = [
    'pro'=>['monthly'=>11970,'annual'=>106200],
    'max'=>['monthly'=>23382,'annual'=>214200],
];

function billingSettings(): array {
    $private = dirname(rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/')).'/ptc-billing/stripe.php';
    if (is_file($private)) return require $private;
    return CFG['STRIPE'] ?? [];
}

function billingReady(array $settings): bool {
    $mode = !empty($settings['sandbox']) ? 'test' : 'live';
    $key = $settings['key'] ?? '';
    return !empty($settings['enabled'])
        && (str_starts_with($key, "rk_{$mode}_") || str_starts_with($key, "sk_{$mode}_"))
        && str_starts_with($settings['secret']??'', 'whsec_');
}

function purchasesEnabled(): bool {
    try {
        $value = sql('SELECT purchases_enabled FROM ptc_checkout_settings WHERE id=1')->fetchColumn();
    } catch (PDOException $error) {
        // Existing installations accept purchases until the first admin change.
        if ((int)($error->errorInfo[1] ?? 0) !== 1146) throw $error;
        return true;
    }
    return $value === false || (int)$value === 1;
}

function savePurchasesEnabled(bool $enabled): void {
    sql('CREATE TABLE IF NOT EXISTS ptc_checkout_settings (
        id TINYINT UNSIGNED PRIMARY KEY,
        purchases_enabled TINYINT UNSIGNED NOT NULL
    ) ENGINE=InnoDB');
    sql('INSERT INTO ptc_checkout_settings(id,purchases_enabled) VALUES(1,?)
         ON DUPLICATE KEY UPDATE purchases_enabled=?',[(int)$enabled,(int)$enabled]);
}

function billingSchema(): void {
    static $initialized = false;
    if ($initialized) return;
    sql("CREATE TABLE IF NOT EXISTS planea_orders (
        reference CHAR(48) PRIMARY KEY,
        user_id BIGINT UNSIGNED NOT NULL,
        plan VARCHAR(12) NOT NULL,
        months INT NOT NULL,
        cents INT NOT NULL,
        session_id VARCHAR(128) UNIQUE,
        paid_at DATETIME NULL,
        expires_at DATETIME NULL,
        INDEX (user_id, expires_at)
    ) ENGINE=InnoDB");
    sql("CREATE TABLE IF NOT EXISTS planea_recurring (
        reference CHAR(48) PRIMARY KEY,
        subscription_id VARCHAR(128) NOT NULL UNIQUE,
        cancel_pending TINYINT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB");
    $initialized = true;
}

// Close only an unpaid Checkout session belonging to the signed-in customer.
// Stripe may finish a payment while the customer is switching plans.
function expirePendingCheckout(array $cfg, string $sessionId): bool {
    if (!preg_match('/^cs_(test|live)_[A-Za-z0-9]+$/D',$sessionId)) return false;
    $url='https://api.stripe.com/v1/checkout/sessions/'.$sessionId.'/expire';
    $curl=curl_init($url);
    curl_setopt_array($curl,[
        CURLOPT_POSTFIELDS=>'', CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_TIMEOUT=>15,
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['key'],'Stripe-Version: 2024-06-20']
    ]);
    $result=json_decode((string)curl_exec($curl),true);
    return ($result['id']??'')===$sessionId && ($result['status']??'')==='expired'
        && ($result['payment_status']??'')==='unpaid';
}

function billingRoute(array|false $user): never {
    $cfg = billingSettings();
    $plan = $_POST['plan'] ?? '';
    $period = $_POST['period'] ?? '';
    if (!billingReady($cfg) || !$user || (!empty($cfg['sandbox']) && !admin($user))
        || $_SERVER['REQUEST_METHOD']!=='POST' || !csrfValid() || !is_string($plan) || !is_string($period)
        || !isset(ACCESS_PRICES[$plan][$period])) {
        http_response_code(403);
        exit;
    }
    if (!purchasesEnabled()) go('upgrade');
    billingSchema();
    $months = $period==='annual' ? 12 : 1;
    $amount = ACCESS_PRICES[$plan][$period];
    $ref = bin2hex(random_bytes(24));
    db()->beginTransaction();
    $current = account((int)$user['id'],true);
    if (!$current || $current['plan']!=='free') {
        db()->rollBack();
        go('upgrade');
    }
    $pending = sql('SELECT reference,session_id FROM planea_orders WHERE user_id=? AND paid_at IS NULL AND expires_at>UTC_TIMESTAMP() ORDER BY expires_at DESC LIMIT 1',[$user['id']])->fetch();
    if ($pending) {
        db()->rollBack();
        if (!$pending['session_id'] || !expirePendingCheckout($cfg,$pending['session_id'])) {
            go('upgrade?pending=1');
        }
        db()->beginTransaction();
        $current = account((int)$user['id'],true);
        sql('DELETE FROM planea_orders WHERE user_id=? AND reference=? AND session_id=? AND paid_at IS NULL',
            [$user['id'],$pending['reference'],$pending['session_id']]);
        if (!$current || $current['plan']!=='free' || sql('SELECT 1 FROM planea_orders WHERE user_id=? AND paid_at IS NULL AND expires_at>UTC_TIMESTAMP()',[$user['id']])->fetchColumn()) {
            db()->rollBack();
            go('upgrade?pending=1');
        }
    }
    $expires = time()+1860;
    sql('INSERT INTO planea_orders(reference,user_id,plan,months,cents,expires_at) VALUES (?,?,?,?,?,?)',
        [$ref,$user['id'],$plan,$months,$amount,gmdate('Y-m-d H:i:s',$expires)]);
    db()->commit();
    $request = [
        'mode'=>$months===1?'subscription':'payment','payment_method_types'=>['card'],
        'customer_email'=>$user['email'],'client_reference_id'=>$ref,
        'metadata'=>['planea_order'=>$ref],'expires_at'=>$expires,
        'success_url'=>url('upgrade?paid=1'),'cancel_url'=>url('upgrade'),
        'line_items'=>[['quantity'=>1,'price_data'=>[
            'currency'=>'mxn','unit_amount'=>$amount,
            'product_data'=>['name'=>'Planea tu Clase '.ucfirst($plan).' · '.($months===12?'12 meses':'1 mes')]
        ]]]
    ];
    if ($months===1) {
        $request['line_items'][0]['price_data']['recurring']=['interval'=>'month'];
        $request['subscription_data']=['metadata'=>['planea_order'=>$ref]];
    }
    $curl = curl_init('https://api.stripe.com/v1/checkout/sessions');
    curl_setopt_array($curl,[
        CURLOPT_POSTFIELDS=>http_build_query($request), CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_TIMEOUT=>20, CURLOPT_CONNECTTIMEOUT=>5,
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['key'],'Stripe-Version: 2024-06-20','Idempotency-Key: '.$ref]
    ]);
    $session = json_decode((string)curl_exec($curl),true);
    if (!preg_match('~^https://checkout\.stripe\.com/~',$session['url']??'')) {
        if (curl_getinfo($curl,CURLINFO_HTTP_CODE)===400) sql('DELETE FROM planea_orders WHERE reference=? AND paid_at IS NULL',[$ref]);
        http_response_code(502);
        exit(t('Payment unavailable. Please try again later.','Pago temporalmente indisponible. Intenta más tarde.'));
    }
    sql('UPDATE planea_orders SET session_id=? WHERE reference=?',[$session['id'],$ref]);
    header('Location: '.$session['url'],true,303);
    exit;
}

function stripeSignatureValid(string $body,string $header,string $secret): bool {
    $parts = explode(',',$header);
    $time = '';
    foreach ($parts as $field) if (str_starts_with($field,'t=')) $time=substr($field,2);
    if (!$secret || !ctype_digit($time) || abs(time()-(int)$time)>300) return false;
    $signature = hash_hmac('sha256',$time.'.'.$body,$secret);
    foreach ($parts as $field) if (hash_equals('v1='.$signature,$field)) return true;
    return false;
}

function billingWebhook(array $cfg): never {
    $raw = file_get_contents('php://input');
    if (!stripeSignatureValid($raw,$_SERVER['HTTP_STRIPE_SIGNATURE']??'',$cfg['secret']??'')) {
        http_response_code(400);
        exit;
    }
    $event = json_decode($raw,true,64,JSON_THROW_ON_ERROR);
    $session = $event['data']['object'];
    if ($event['livemode']!==empty($cfg['sandbox'])) exit;
    if ($event['type']==='invoice.paid') applyMonthlyInvoice($session);
    $ref = $session['metadata']['planea_order']??'';
    if (!preg_match('/^[a-f0-9]{48}$/D',$ref) || $event['livemode']!==empty($cfg['sandbox'])) exit;
    if (!in_array($event['type'],['checkout.session.completed','checkout.session.expired'],true)) exit;
    billingSchema();
    $id = sql('SELECT user_id FROM planea_orders WHERE reference=?',[$ref])->fetchColumn();
    if (!$id) exit;
    db()->beginTransaction();
    $user = account((int)$id,true);
    $order = sql('SELECT * FROM planea_orders WHERE reference=? FOR UPDATE',[$ref])->fetch();
    if (!$order || $order['paid_at'] || ($order['session_id'] && $order['session_id']!==$session['id'])) {
        db()->rollBack();
        exit;
    }
    if ($event['type']==='checkout.session.expired') {
        sql('DELETE FROM planea_orders WHERE reference=?',[$ref]);
    } else {
        if ((int)$order['months']===1 && $session['mode']==='subscription') { db()->rollBack(); exit; }
        if ($session['mode']!=='payment' || $session['payment_status']!=='paid' || $session['currency']!=='mxn'
            || $session['amount_total']!==(int)$order['cents'] || $session['client_reference_id']!==$ref
            || !$user || !in_array($user['plan'],['free',$order['plan']],true)) {
            db()->rollBack();
            http_response_code(409);
            exit;
        }
        $start = sql('SELECT GREATEST(UTC_TIMESTAMP(),COALESCE(MAX(expires_at),UTC_TIMESTAMP())) FROM planea_orders WHERE user_id=? AND paid_at IS NOT NULL',[$id])->fetchColumn();
        sql('UPDATE planea_orders SET paid_at=UTC_TIMESTAMP(),session_id=?,expires_at=DATE_ADD(?, INTERVAL months MONTH) WHERE reference=?',[$session['id'],$start,$ref]);
        sql('UPDATE users SET plan=? WHERE id=?',[$order['plan'],$id]);
    }
    db()->commit();
    exit;
}

function applyMonthlyInvoice(array $invoice): never {
    $details = $invoice['parent']['subscription_details'] ?? $invoice['subscription_details'] ?? [];
    $ref = $details['metadata']['planea_order'] ?? '';
    $subscription = $details['subscription'] ?? $invoice['subscription'] ?? '';
    if (!preg_match('/^[a-f0-9]{48}$/D',$ref) || !preg_match('/^sub_[a-zA-Z0-9]+$/D',$subscription)) exit;
    if (!in_array($invoice['billing_reason'],['subscription_create','subscription_cycle'],true)) exit;
    billingSchema();
    $id = sql('SELECT user_id FROM planea_orders WHERE reference=?',[$ref])->fetchColumn();
    if (!$id) exit;
    db()->beginTransaction();
    $user = account((int)$id,true);
    $order = sql('SELECT * FROM planea_orders WHERE reference=? FOR UPDATE',[$ref])->fetch();
    $line = $invoice['lines']['data'][0] ?? [];
    $until = (int)($line['period']['end']??0);
    if (!$order || !$user || (int)$order['months']!==1 || $invoice['status']!=='paid'
        || $invoice['currency']!=='mxn' || $invoice['amount_paid']!==(int)$order['cents']
        || ($line['amount']??0)!==(int)$order['cents'] || !$until) {
        db()->rollBack();
        http_response_code(409);
        exit;
    }
    $prior = sql('SELECT subscription_id FROM planea_recurring WHERE reference=?',[$ref])->fetchColumn();
    if (!$prior) {
        sql('INSERT INTO planea_recurring(reference,subscription_id) VALUES (?,?)',[$ref,$subscription]);
    } elseif ($prior!==$subscription) {
        db()->rollBack();
        http_response_code(409);
        exit;
    }
    $end = gmdate('Y-m-d H:i:s',$until);
    if (!$order['paid_at'] || $end>$order['expires_at']) {
        sql('UPDATE planea_orders SET paid_at=UTC_TIMESTAMP(),expires_at=? WHERE reference=?',[$end,$ref]);
        if ($until>time() && $user['plan']==='free') sql('UPDATE users SET plan=? WHERE id=?',[$order['plan'],$id]);
    }
    db()->commit();
    exit;
}

function cancelMonthly(array|false $user): never {
    $cfg = billingSettings();
    if (!$user || !billingReady($cfg) || $_SERVER['REQUEST_METHOD']!=='POST' || !csrfValid()
        || (!empty($cfg['sandbox']) && !admin($user))) {
        http_response_code(403);
        exit;
    }
    $id = sql('SELECT subscription_id FROM planea_recurring JOIN planea_orders USING(reference) WHERE user_id=? AND reference=? AND cancel_pending=0',[$user['id'],$_POST['reference']??''])->fetchColumn();
    if (!$id) go('upgrade');
    $curl = curl_init('https://api.stripe.com/v1/subscriptions/'.rawurlencode($id));
    curl_setopt_array($curl,[
        CURLOPT_POSTFIELDS=>'cancel_at_period_end=true',CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['key']]
    ]);
    $result = json_decode((string)curl_exec($curl),true);
    if (($result['id']??'')!==$id || empty($result['cancel_at_period_end'])) {
        http_response_code(502);
        exit(t('Cancellation unconfirmed. Contact support.','Cancelación sin confirmar. Contacta a soporte.'));
    }
    sql('UPDATE planea_recurring SET cancel_pending=1 WHERE subscription_id=?',[$id]);
    go('upgrade');
}
