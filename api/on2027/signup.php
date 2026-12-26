<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/on2027.php';

require_method('POST');
require_fetch_header();
$body = read_json_body();

// Honeypot: echte bezoekers laten dit veld leeg.
if (trim((string)($body['website'] ?? '')) !== '') {
    json_response(['ok' => true]);
}

$naam = on2027_clean_name((string)($body['naam'] ?? ''));
$email = strtolower(trim((string)($body['email'] ?? '')));
$aantal = (int)($body['aantal'] ?? 0);

if ($naam === '' || mb_strlen($naam) > 80) {
    json_response(['ok' => false, 'error' => 'Vul je naam in (maximaal 80 tekens).'], 422);
}
if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'error' => 'Vul een geldig e-mailadres in.'], 422);
}
if ($aantal < 1 || $aantal > 3) {
    json_response(['ok' => false, 'error' => 'Kies 1, 2 of 3 gerechtjes.'], 422);
}

$pdo = db();
on2027_ensure_table($pdo);

$ipHash = hash_hmac('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? ''), (string)OTP_PEPPER);
$stmt = $pdo->prepare('SELECT COUNT(*) FROM on2027_deelnemers WHERE ip_hash = :ip AND created_at > :since');
$stmt->execute(['ip' => $ipHash, 'since' => date('Y-m-d H:i:s', time() - 3600)]);
if ((int)$stmt->fetchColumn() >= 10) {
    json_response(['ok' => false, 'error' => 'Te veel aanmeldingen vanaf dit netwerk. Probeer het later opnieuw.'], 429);
}

// Zelfde e-mailadres opnieuw: naam en aantal bijwerken zolang er nog geen land is toegewezen.
$stmt = $pdo->prepare('SELECT id, land_id FROM on2027_deelnemers WHERE email = :email');
$stmt->execute(['email' => $email]);
$existing = $stmt->fetch();
if ($existing) {
    if ($existing['land_id'] === null) {
        $upd = $pdo->prepare('UPDATE on2027_deelnemers SET naam = :naam, aantal = :aantal WHERE id = :id');
        $upd->execute(['naam' => $naam, 'aantal' => $aantal, 'id' => $existing['id']]);
    }
} else {
    $ins = $pdo->prepare('INSERT INTO on2027_deelnemers (naam, email, aantal, ip_hash, created_at)
        VALUES (:naam, :email, :aantal, :ip, :now)');
    $ins->execute(['naam' => $naam, 'email' => $email, 'aantal' => $aantal, 'ip' => $ipHash, 'now' => date('Y-m-d H:i:s')]);
}

// Zelfde antwoord voor nieuw en bestaand adres: lekt niet wie al is aangemeld.
json_response(['ok' => true]);
