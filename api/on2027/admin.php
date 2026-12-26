<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/on2027.php';

$method = require_method('GET', 'POST');
$user = current_user();
if (!on2027_is_admin($user)) {
    json_response(['ok' => false, 'error' => 'Geen toegang.'], 403);
}
$pdo = db();
on2027_ensure_table($pdo);

function on2027_state(PDO $pdo): array
{
    $rows = $pdo->query('SELECT id, naam, email, aantal, land_id, gerechten, gemaild_op, wissels FROM on2027_deelnemers ORDER BY created_at, id')->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $c = $r['land_id'] ? on2027_country($r['land_id']) : null;
        $out[] = ['id' => (int)$r['id'], 'naam' => $r['naam'], 'email' => $r['email'], 'aantal' => (int)$r['aantal'],
            'land' => $c['land'] ?? null,
            'gerechten' => $c ? array_map(fn($i) => $c['gerechten'][(int)$i]['naam'], array_filter(explode(',', (string)$r['gerechten']), 'strlen')) : [],
            'gemaild' => $r['gemaild_op'] !== null, 'wissels' => (int)$r['wissels']];
    }
    return $out;
}

if ($method === 'GET') {
    json_response(['ok' => true, 'deelnemers' => on2027_state($pdo)]);
}

require_fetch_header();
$body = read_json_body();
$action = (string)($body['action'] ?? '');

if ($action === 'assign') {
    // Alleen deelnemers zonder land, tenzij reset=true (dan begint de verdeling opnieuw;
    // al verstuurde mails blijven natuurlijk verstuurd, dus reset is geblokkeerd voor die deelnemers).
    $reset = ($body['reset'] ?? false) === true;
    if ($reset) {
        $pdo->exec('UPDATE on2027_deelnemers SET land_id = NULL, gerechten = NULL, toegewezen_op = NULL WHERE gemaild_op IS NULL');
    }
    $todo = $pdo->query('SELECT id, aantal FROM on2027_deelnemers WHERE land_id IS NULL')->fetchAll();
    $load = [];
    foreach ($pdo->query('SELECT land_id, COUNT(*) n FROM on2027_deelnemers WHERE land_id IS NOT NULL GROUP BY land_id')->fetchAll() as $r) {
        $load[$r['land_id']] = (int)$r['n'];
    }
    $plan = on2027_plan($todo, on2027_countries(), $load);
    $upd = $pdo->prepare('UPDATE on2027_deelnemers SET land_id = :land, gerechten = :g, toegewezen_op = :now WHERE id = :id AND land_id IS NULL');
    $pdo->beginTransaction();
    foreach ($plan as $id => $p) {
        $upd->execute(['land' => $p['land'], 'g' => implode(',', $p['gerechten']), 'now' => date('Y-m-d H:i:s'), 'id' => $id]);
    }
    $pdo->commit();
    json_response(['ok' => true, 'toegewezen' => count($plan), 'deelnemers' => on2027_state($pdo)]);
}

if ($action === 'mail') {
    // Verstuurt alleen naar deelnemers met een land die nog geen mail kregen.
    $rows = $pdo->query('SELECT id, naam, email, land_id, gerechten, wissels FROM on2027_deelnemers WHERE land_id IS NOT NULL AND gemaild_op IS NULL')->fetchAll();
    $sent = 0; $failed = 0;
    $mark = $pdo->prepare('UPDATE on2027_deelnemers SET gemaild_op = :now WHERE id = :id');
    foreach ($rows as $r) {
        $c = on2027_country($r['land_id']);
        $idx = array_map('intval', array_filter(explode(',', (string)$r['gerechten']), 'strlen'));
        if ($c && $idx && on2027_send_assignment($r['email'], $r['naam'], $c, $idx, on2027_new_token($pdo, (int)$r['id']), ON2027_MAX_WISSELS - (int)$r['wissels'])) {
            $mark->execute(['now' => date('Y-m-d H:i:s'), 'id' => $r['id']]);
            $sent++;
        } else {
            $failed++;
        }
    }
    json_response(['ok' => true, 'verstuurd' => $sent, 'mislukt' => $failed, 'deelnemers' => on2027_state($pdo)]);
}

if ($action === 'delete') {
    $id = (int)($body['id'] ?? 0);
    $pdo->prepare('DELETE FROM on2027_deelnemers WHERE id = :id')->execute(['id' => $id]);
    json_response(['ok' => true, 'deelnemers' => on2027_state($pdo)]);
}

json_response(['ok' => false, 'error' => 'Onbekende actie.'], 400);
