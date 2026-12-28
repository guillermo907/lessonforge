<?php
declare(strict_types=1);
function growthSettings(): array {
    return sql('SELECT * FROM forge_growth_settings WHERE id=1')->fetch();
}
function guestOwner(): string {
    return $_SESSION['guest_owner'] ??= bin2hex(random_bytes(32));
}
function guestRow(int $id): array|false {
    return sql("SELECT id,brief,content FROM forge_guests WHERE id=? AND owner=? AND status='done' AND claimed IS NULL AND created_at>NOW()-INTERVAL 7 DAY",[$id,guestOwner()])->fetch();
}
// Opaque URL identifiers are derived with the private session owner as key.
function guestToken(int $id): string {
    return hash_hmac('sha256', 'guest-resource:'.$id, guestOwner());
}
function guestRowByToken(string $token): array|false {
    if (!isset($_SESSION['guest_owner'])) return false;
    foreach (sql("SELECT id FROM forge_guests WHERE owner=? AND status='done' AND claimed IS NULL AND created_at>NOW()-INTERVAL 7 DAY", [guestOwner()]) as $row) {
        if (hash_equals(guestToken((int)$row['id']), $token)) return guestRow((int)$row['id']);
    }
    return false;
}
function claimGuest(int $uid): ?int {
    $owner=$_SESSION['guest_owner']??null;
    if (!$owner) return null;
    db()->beginTransaction();
    try {
        $rows=sql("SELECT * FROM forge_guests WHERE owner=? AND status='done' AND claimed IS NULL AND created_at>NOW()-INTERVAL 7 DAY FOR UPDATE",[$owner])->fetchAll();
        $last=null;
        foreach ($rows as $row) {
            $last=insertResource($uid,json_decode($row['brief'],true),json_decode($row['content'],true));
            sql('UPDATE forge_guests SET claimed=?,brief=NULL,content=NULL WHERE id=?',[$uid,$row['id']]);
        }
        db()->commit();
        if ($last && function_exists('planEvent')) planEvent('saved');
        return $last;
    } catch(Throwable $e) { db()->rollBack(); throw $e; }
}
function shareRow(string $token): array|false {
    return sql('SELECT r.*,s.token,s.listed,s.keys_visible FROM forge_shares s JOIN resources r ON r.id=s.resource_id WHERE s.token=?',[$token])->fetch();
}
