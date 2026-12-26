<?php
declare(strict_types=1);

/**
 * Samen eten (on2027): aanmeldingen, landtoewijzing en e-mail.
 * Aparte tabel, los van het hoofdschema van LeerCraft, zodat de bestaande
 * schemacontrole en migraties niet veranderen.
 */

const ON2027_ADMIN_EMAIL = 'richard.vos@outlook.com';
const ON2027_MAX_WISSELS = 3;

function on2027_countries(): array
{
    static $countries = null;
    if ($countries === null) {
        $countries = json_decode((string)file_get_contents(__DIR__ . '/../../on2027/landen.json'), true, 512, JSON_THROW_ON_ERROR);
    }
    return $countries;
}

function on2027_ensure_table(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS on2027_deelnemers (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        naam VARCHAR(80) NOT NULL,
        email VARCHAR(190) NOT NULL,
        aantal TINYINT UNSIGNED NOT NULL DEFAULT 2,
        land_id VARCHAR(40) NULL,
        gerechten VARCHAR(10) NULL,
        wissels TINYINT UNSIGNED NOT NULL DEFAULT 0,
        vorige_landen VARCHAR(600) NULL,
        token_hash CHAR(64) NULL,
        ip_hash CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL,
        toegewezen_op DATETIME NULL,
        gemaild_op DATETIME NULL,
        UNIQUE KEY uq_on2027_email (email),
        KEY idx_on2027_ip (ip_hash, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

function on2027_is_admin(?array $user): bool
{
    return $user !== null && strtolower($user['email']) === ON2027_ADMIN_EMAIL;
}

function on2027_clean_name(string $name): string
{
    $name = preg_replace('/[\x00-\x1f\x7f]+/u', ' ', $name) ?? '';
    return trim(preg_replace('/\s+/u', ' ', $name) ?? '');
}

/**
 * Verdeel landen zo gelijk mogelijk over de deelnemers en kies per deelnemer
 * $aantal opeenvolgende gerechten van dat land, zodat deelnemers met hetzelfde
 * land (bij meer deelnemers dan landen) zoveel mogelijk verschillende gerechten maken.
 *
 * @param array<int,array{id:int,aantal:int}> $participants
 * @return array<int,array{land:string,gerechten:int[]}> per deelnemer-id
 */
function on2027_plan(array $participants, array $countries, array $existingLoad = []): array
{
    $load = [];
    $cursor = [];
    foreach ($countries as $c) {
        $load[$c['id']] = (int)($existingLoad[$c['id']] ?? 0);
        $cursor[$c['id']] = 0;
    }
    shuffle($participants);
    $plan = [];
    foreach ($participants as $p) {
        $min = min($load);
        $candidates = array_keys(array_filter($load, fn($n) => $n === $min));
        $land = $candidates[random_int(0, count($candidates) - 1)];
        $count = max(2, min(3, (int)$p['aantal']));
        $dishes = [];
        for ($i = 0; $i < $count; $i++) {
            $dishes[] = ($cursor[$land] + $i) % 3;
        }
        $cursor[$land] = ($cursor[$land] + $count) % 3;
        $load[$land]++;
        $plan[(int)$p['id']] = ['land' => (string)$land, 'gerechten' => $dishes];
    }
    return $plan;
}

function on2027_country(string $id): ?array
{
    foreach (on2027_countries() as $c) {
        if ($c['id'] === $id) return $c;
    }
    return null;
}

function on2027_mail_body(string $naam, array $country, array $dishIdx, string $token, int $wisselsOver): string
{
    $dishes = $country['gerechten'];
    $lines = ["Hallo {$naam},", '',
        "Het land voor het samen eten is bekend. Jij krijgt: {$country['land']}.", '',
        'Maak ' . count($dishIdx) . ' gerechten uit dit land, elk in hapjesformaat voor 5 personen. Ons voorstel:', ''];
    foreach ($dishIdx as $i) {
        $d = $dishes[$i];
        $lines[] = '* ' . $d['naam'] . ' (' . $d['soort'] . ')';
        $lines[] = '  ' . $d['beschrijving'];
        $lines[] = '  ' . $d['hoeveelheid'];
        $lines[] = '  Ingrediënten (hapjesformaat, 5 personen): ' . implode(', ', $d['ingredienten']) . '.';
        $lines[] = '  Glutenvrij: ' . $d['glutenvrij'];
        $lines[] = '  Lactosevrij: ' . $d['lactosevrij'];
        $lines[] = '';
    }
    $others = array_values(array_diff([0, 1, 2], $dishIdx));
    if ($others) {
        $lines[] = 'Meer voorbeeldgerechten uit ' . $country['land'] . ' als je liever iets anders maakt:';
        foreach ($others as $i) {
            $d = $dishes[$i];
            $lines[] = '* ' . $d['naam'] . ': ' . $d['beschrijving'];
            $lines[] = '  Glutenvrij: ' . $d['glutenvrij'];
            $lines[] = '  Lactosevrij: ' . $d['lactosevrij'];
        }
        $lines[] = '';
    }
    $lines[] = 'Liever je eigen gerecht? Dat mag: je mag ook een eigen gerecht uit ' . $country['land'] . ' maken in plaats van';
    $lines[] = 'een van de voorstellen. Houd het aantal van ' . count($dishIdx) . ' gerechten aan, maak elk gerecht in hapjesformaat voor 5 personen en maak het bij voorkeur glutenvrij en lactosevrij.';
    $lines[] = '';
    $lines[] = 'Let op: er eten mensen mee die glutenvrij en lactosevrij nodig hebben. Maak je gerecht daarom';
    $lines[] = 'bij voorkeur glutenvrij en lactosevrij. Lees etiketten (bouillon, sojasaus, kruidenmixen)';
    $lines[] = 'en gebruik schoon keukengerei, want ook kruimels kunnen gluten overbrengen.';
    $lines[] = '';
    $lines[] = 'Alle landen en gerechten staan ook in de PDF: https://leercraft.nl/on2027/';
    $lines[] = '';
    $lines[] = 'Is dit land echt niets voor jou? Je mag tot ' . ON2027_MAX_WISSELS . ' keer wisselen naar een ander land.';
    $lines[] = 'Je hebt nog ' . $wisselsOver . ' wissel' . ($wisselsOver === 1 ? '' : 's') . ' over. Zo doe je dat:';
    $lines[] = '1. Open je persoonlijke link: https://leercraft.nl/on2027/?mijn=' . $token;
    $lines[] = '2. Klik op "Wissel van land". Je krijgt meteen een ander land (nooit een land dat je al had).';
    $lines[] = '3. Je ontvangt een nieuwe e-mail met je nieuwe land en gerechten.';
    $lines[] = 'Deel je persoonlijke link niet met anderen; wie de link heeft, kan jouw land wisselen.';
    $lines[] = '';
    $lines[] = 'Groetjes,';
    $lines[] = 'LeerCraft';
    return implode("\n", $lines) . "\n";
}

function on2027_send_assignment(string $email, string $naam, array $country, array $dishIdx, string $token, int $wisselsOver): bool
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !filter_var(MAIL_FROM, FILTER_VALIDATE_EMAIL)
        || preg_match('/[\r\n]/', MAIL_FROM_NAME)) {
        return false;
    }
    if (defined('MAIL_DISABLED') && MAIL_DISABLED) return false;
    $subject = 'Jouw land voor het samen eten: ' . $country['land'];
    $headers = implode("\r\n", [
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
        'Content-Type: text/plain; charset=UTF-8',
    ]);
    return @mail($email, '=?UTF-8?B?' . base64_encode($subject) . '?=', on2027_mail_body($naam, $country, $dishIdx, $token, $wisselsOver), $headers);
}

/** Maakt een nieuw persoonlijk token; alleen de hash wordt bewaard. */
function on2027_new_token(PDO $pdo, int $id): string
{
    $token = bin2hex(random_bytes(16));
    $pdo->prepare('UPDATE on2027_deelnemers SET token_hash = :h WHERE id = :id')
        ->execute(['h' => hash('sha256', $token), 'id' => $id]);
    return $token;
}

function on2027_find_by_token(PDO $pdo, string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/D', $token)) return null;
    $stmt = $pdo->prepare('SELECT * FROM on2027_deelnemers WHERE token_hash = :h');
    $stmt->execute(['h' => hash('sha256', $token)]);
    return $stmt->fetch() ?: null;
}

/** Kiest een ander land: nooit het huidige of eerder gehad, het minst bezette eerst. */
function on2027_pick_swap(PDO $pdo, array $row): ?string
{
    $had = array_filter(explode(',', (string)$row['vorige_landen']), 'strlen');
    $had[] = (string)$row['land_id'];
    $load = [];
    foreach (on2027_countries() as $c) $load[$c['id']] = 0;
    foreach ($pdo->query('SELECT land_id, COUNT(*) n FROM on2027_deelnemers WHERE land_id IS NOT NULL GROUP BY land_id')->fetchAll() as $r) {
        if (isset($load[$r['land_id']])) $load[$r['land_id']] = (int)$r['n'];
    }
    foreach ($had as $h) unset($load[$h]);
    if (!$load) return null;
    $min = min($load);
    $cands = array_keys(array_filter($load, fn($n) => $n === $min));
    return (string)$cands[random_int(0, count($cands) - 1)];
}
