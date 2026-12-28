<?php

declare(strict_types=1);

// The entry point is shared by both sites. Keys live one level above each document root.
final class PulsoSignup
{
    private const COOKIE = '__Host-pulso_signup';

    private const VERIFY = '__Host-pulso_check';

    private static function key(): string
    {
        $path = dirname(__DIR__).'/pulso-signup-private.php';
        $key = is_file($path) ? require $path : '';

        return is_string($key) && preg_match('/^[a-zA-Z0-9]{52}$/D', $key) ? $key : '';
    }

    private static function uuid($value): bool
    {
        return is_string($value) && preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/iD', $value) === 1;
    }

    private static function cookie(string $name, string $value, int $seconds): void
    {
        setcookie($name, $value, ['expires' => time() + $seconds, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    }

    private static function sign(string $name, string $id, string $key): string
    {
        return $id.'.'.hash_hmac('sha256', $name.'|'.$id, $key);
    }

    private static function take(string $name): ?string
    {
        $cookie = $_COOKIE[$name] ?? null;
        if (! is_string($cookie)) {
            return null;
        }
        unset($_COOKIE[$name]);
        self::cookie($name, '', -3600);
        $click = explode('.', $cookie, 2)[0];
        $key = self::key();

        return self::uuid($click) && $key !== '' && hash_equals(self::sign($name, $click, $key), $cookie) ? $click : null;
    }

    // Called only after a successful login. A returning account consumes the click without credit.
    public static function account(bool $created, ?int $awaitChoice = null): void
    {
        try {
            $click = self::take(self::COOKIE);
            if (! $created || ! $click) {
                return;
            }
            if ($awaitChoice !== null) {
                $_SESSION['pulso_signup'] = ['id' => $awaitChoice, 'click' => $click, 'expires' => time() + 86400 * 30];

                return;
            }
            self::queue($click);
        } catch (Throwable) {
            error_log('Campaign attribution unavailable');
        }
    }

    public static function consent(int $id, bool $allowed): void
    {
        $pending = $_SESSION['pulso_signup'] ?? [];
        unset($_SESSION['pulso_signup']);
        if ($allowed && ($pending['id'] ?? null) === $id && ($pending['expires'] ?? 0) > time() && self::uuid($pending['click'] ?? null)) {
            self::queue($pending['click']);
        }
    }

    private static function queue(string $click): void
    {
        register_shutdown_function(static function () use ($click) {
            try {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }
                if (function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                }
                if (! self::send($click, 'registration')) {
                    error_log('Pulso registration delivery failed');
                }
            } catch (Throwable) {
                error_log('Pulso registration delivery unavailable');
            }
        });
    }

    private static function send(string $click, string $event): bool
    {
        $key = self::key();
        if (! $key || ! function_exists('curl_init')) {
            return false;
        }
        $handle = curl_init('https://pulso.planeatuclase.com.mx/hooks/campaign/event');
        curl_setopt_array($handle, [
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json', 'Authorization: Bearer '.$key],
            CURLOPT_POSTFIELDS => json_encode(compact('click', 'event'), JSON_THROW_ON_ERROR),
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 4, CURLOPT_FOLLOWLOCATION => false,
        ]);
        $response = curl_exec($handle);

        return curl_getinfo($handle, CURLINFO_RESPONSE_CODE) === 200 && is_string($response) && (json_decode($response, true)['ok'] ?? false) === true;
    }

    public static function enter(): void
    {
        header('Cache-Control: private, no-store');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex');
        $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
        if (! in_array($host, ['jazzcoda.com', 'planeatuclase.com.mx'], true) || $_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(404);

            return;
        }
        if (isset($_GET['finish_check'])) {
            $id = self::take(self::VERIFY);
            header('Content-Type: application/json');
            if (! $id) {
                http_response_code(403);

                return;
            }
            echo json_encode(['verified' => self::send($id, 'test_registration')]);

            return;
        }
        $click = $_GET['pulso_click'] ?? null;
        $key = self::key();
        if (isset($_GET['check'])) {
            // A signed smoke test gets a different cookie and cannot credit any campaign.
            $ts = (int) ($_GET['ts'] ?? 0);
            $mac = hash_hmac('sha256', "check|$host|$click|$ts", hash('sha256', $key));
            if (! $key || ! self::uuid($click) || abs(time() - $ts) > 120 || ! is_string($_GET['check']) || ! hash_equals($mac, $_GET['check'])) {
                http_response_code(403);

                return;
            }
            $files = $host === 'jazzcoda.com' ? ['/api/index.php' => 'PulsoSignup::account', '/api/users.php' => 'PulsoSignup::consent'] : ['/index.php' => 'PulsoSignup::account', '/app/google.php' => 'PulsoSignup::account'];
            foreach ($files as $file => $marker) {
                if (! str_contains((string) @file_get_contents(__DIR__.$file), $marker)) {
                    http_response_code(503);

                    return;
                }
            }
            self::cookie(self::VERIFY, self::sign(self::VERIFY, $click, $key), 120);
            header('Location: /pulso-entry.php?finish_check=1', true, 303);

            return;
        }
        $to = $_GET['to'] ?? '/';
        if (! is_string($to) || strlen($to) > 200 || ! preg_match('~^/(?:[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*/?)?$~D', $to)) {
            $to = '/';
        }
        $utm = [];
        if (self::uuid($click) && self::uuid($_GET['utm_campaign'] ?? null) && in_array($_GET['utm_source'] ?? null, ['instagram', 'facebook', 'youtube', 'story', 'inbox', 'other'], true)) {
            if ($key && ($_SERVER['HTTP_SEC_GPC'] ?? '') !== '1' && ($_SERVER['HTTP_DNT'] ?? '') !== '1') {
                self::cookie(self::COOKIE, self::sign(self::COOKIE, $click, $key), 30 * 86400);
            } elseif (isset($_COOKIE[self::COOKIE])) {
                self::cookie(self::COOKIE, '', -3600);
            }
            $utm = ['utm_source' => $_GET['utm_source'], 'utm_medium' => 'social', 'utm_campaign' => $_GET['utm_campaign']];
        }
        header('Location: '.$to.($utm ? '?'.http_build_query($utm) : ''), true, 302);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    PulsoSignup::enter();
    exit;
}
