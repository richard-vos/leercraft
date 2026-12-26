<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/on2027.php';

/** Persoonlijke pagina van een deelnemer: eigen land bekijken en maximaal 3x wisselen. */
$method = require_method('GET', 'POST');
$pdo = db();
on2027_ensure_table($pdo);

if ($method === 'GET') {
    $token = (string)($_GET['token'] ?? '');
} else {
    require_fetch_header();
    $body = read_json_body();
    $token = (string)($body['token'] ?? '');
}
$row = on2027_find_by_token($pdo, $token);
if (!$row || $row['land_id'] === null) {
    json_response(['ok' => false, 'error' => 'Deze persoonlijke link is niet geldig.'], 404);
}

function on2027_mine(array $row): array
{
    $c = on2027_country((string)$row['land_id']);
    $idx = array_map('intval', array_filter(explode(',', (string)$row['gerechten']), 'strlen'));
    return ['naam' => $row['naam'], 'land' => $c['land'] ?? '', 'aantal' => (int)$row['aantal'],
        'wisselsOver' => max(0, ON2027_MAX_WISSELS - (int)$row['wissels']),
        'gekozen' => array_map(fn($i) => $c['gerechten'][$i], $idx),
        'overig' => array_map(fn($i) => $c['gerechten'][$i], array_values(array_diff([0, 1, 2], $idx)))];
}

if ($method === 'POST') {
    if (($body['action'] ?? '') !== 'wissel') {
        json_response(['ok' => false, 'error' => 'Onbekende actie.'], 400);
    }
    if ((int)$row['wissels'] >= ON2027_MAX_WISSELS) {
        json_response(['ok' => false, 'error' => 'Je hebt al ' . ON2027_MAX_WISSELS . ' keer gewisseld.'], 409);
    }
    $new = on2027_pick_swap($pdo, $row);
    if ($new === null) {
        json_response(['ok' => false, 'error' => 'Er zijn geen andere landen meer beschikbaar.'], 409);
    }
    $count = max(2, min(3, (int)$row['aantal']));
    $dishes = range(0, $count - 1);
    $had = array_filter(explode(',', (string)$row['vorige_landen']), 'strlen');
    $had[] = (string)$row['land_id'];
    // Conditionele update voorkomt dat gelijktijdige klikken het maximum overschrijden.
    $upd = $pdo->prepare('UPDATE on2027_deelnemers SET land_id = :land, gerechten = :g, wissels = wissels + 1,
        vorige_landen = :had WHERE id = :id AND wissels = :wissels');
    $upd->execute(['land' => $new, 'g' => implode(',', $dishes), 'had' => implode(',', $had),
        'id' => $row['id'], 'wissels' => $row['wissels']]);
    if ($upd->rowCount() !== 1) {
        json_response(['ok' => false, 'error' => 'Het wisselen is niet gelukt. Probeer het opnieuw.'], 409);
    }
    $stmt = $pdo->prepare('SELECT * FROM on2027_deelnemers WHERE id = :id');
    $stmt->execute(['id' => $row['id']]);
    $row = $stmt->fetch();
    $c = on2027_country($new);
    on2027_send_assignment($row['email'], $row['naam'], $c, $dishes, $token, ON2027_MAX_WISSELS - (int)$row['wissels']);
}

json_response(['ok' => true, 'mijn' => on2027_mine($row)]);
