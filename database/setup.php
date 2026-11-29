<?php
// Membuat database, tabel, akun demo, dan data contoh.
// Jalankan: docker compose exec app php database/setup.php   (PERINGATAN: semua data lama dihapus)
declare(strict_types=1);

// Script ini sengaja ada di luar public/ dan hanya boleh jalan dari CLI.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$config = require dirname(__DIR__) . '/config/config.php';

$passwords = $config['demo_passwords'];
foreach ($passwords as $role => $password) {
    // Sama dengan aturan register: 8–72 karakter (batas bcrypt).
    if (strlen($password) < 8 || strlen($password) > 72) {
        exit('Isi ' . strtoupper($role) . "_PASSWORD (8–72 karakter) di file .env dulu, lalu jalankan ulang docker compose up -d.\n");
    }
}

$db = $config['db'];
if (!preg_match('/^[A-Za-z0-9_]+$/', $db['name'])) {
    exit("Nama database hanya boleh huruf, angka, dan underscore.\n");
}

$pdo = new PDO(
    "mysql:host={$db['host']};port={$db['port']};charset=utf8mb4",
    $db['user'],
    $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$db['name']}`");
$pdo->exec("SET time_zone = '+07:00'");

$schema = file_get_contents(__DIR__ . '/schema.sql');
foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
    $pdo->exec($statement);
}
echo "Tabel dibuat.\n";

$insertUser = $pdo->prepare(
    'INSERT INTO users (username, display_name, email, password_hash, role) VALUES (?, ?, ?, ?, ?)'
);
$users = [
    ['ghian', 'Ghian', 'ghian@acecast.test', 'admin'],
    ['dafi', 'Dafi', 'dafi@acecast.test', 'editor'],
    ['marcel', 'Marcel', 'marcel@acecast.test', 'member'],
];
$userId = [];
foreach ($users as [$username, $name, $email, $role]) {
    $insertUser->execute([$username, $name, $email, password_hash($passwords[$role], PASSWORD_DEFAULT), $role]);
    $userId[$username] = (int) $pdo->lastInsertId();
}


// --- Data esports di bawah ini diambil dari vlr.gg (snapshot 29 November 2026, waktu WIB). ---
// Nama tim, turnamen, jadwal, dan skor adalah fakta dari vlr.gg. Isi berita adalah ringkasan
// berbahasa Inggris yang ditulis ulang sendiri (bukan salinan artikel), dengan link sumber di akhir.
// Data ini statis: aplikasi tidak mengambil data dari vlr.gg saat berjalan.

$insertTeam = $pdo->prepare('INSERT INTO teams (name, short_name, country_code, created_by) VALUES (?, ?, ?, ?)');
$teams = [
    ['Jade Lions', 'JDL', 'PH'], ['MC3D Esports', 'MC3D', 'PH'], ["Frankie's Friends", 'FF', 'SG'],
    ['Oasis Gaming', 'OG', 'PH'], ['GODX', 'GODX', 'TH'], ['Xipto Esports', 'XIP', 'TH'],
    ['Fancy United Esports', 'FUE', 'VN'], ['Shang', 'SHG', 'VN'], ['GodLike Esports', 'GDL', 'IN'],
    ['Kryon Esports', 'KRY', 'IN'], ['Revenant XSpark', 'RXS', 'IN'], ['SIGN Esports', 'SIGN', 'IN'],
    ['Nongshim RedForce', 'NS', 'KR'], ['For You', 'FY', 'KR'], ['ToBe Gaming', 'TOBE', 'KR'],
    ['Not Outdone Anywhere', 'NOA', 'KR'], ['VARREL', 'VRL', 'JP'], ['Dplus Esports', 'DK', 'KR'],
    ['KIWOOM DRX', 'DRX', 'KR'], ['30 Attack', '30A', 'KR'], ['MeatZn', 'MZN', 'NZ'],
    ['Finishers', 'FIN', 'AU'], ['TROOPERS', 'TRP', 'AU'], ['Bonkers', 'BNK', 'AU'],
    ['Enterprise Esports', 'ENT', 'CZ'], ['GIANTX', 'GX', 'EU'], ['Mandatory', 'MDY', 'FR'],
    ['La Masia', 'LMS', 'FR'], ['CGN Esports', 'CGN', 'DE'], ['F9 EICAR', 'F9', 'FR'],
    ['Barça eSports', 'BAR', 'ES'], ['Joblife', 'JL', 'EU'], ['UCAM Esports Club', 'UCAM', 'EU'],
    ['Eintracht Frankfurt', 'EF', 'DE'], ['WIP Esports', 'WIP', 'EU'], ['MIR', 'MIR', 'RU'],
];
$teamId = [];
foreach ($teams as [$name, $short, $country]) {
    $insertTeam->execute([$name, $short, $country, $userId['ghian']]);
    $teamId[$name] = (int) $pdo->lastInsertId();
}

// Turnamen dibagi antara dafi (editor) dan ghian (admin) supaya ada demo ownership/IDOR.
// Urutan penting untuk tests/security_smoke.sh: id 1 milik dafi, id 2 milik ghian.
$insertTournament = $pdo->prepare(
    'INSERT INTO tournaments (name, location, start_date, end_date, description, created_by) VALUES (?, ?, ?, ?, ?, ?)'
);
$tournaments = [
    'sea1' => ['VCT 2027: Pacific Kickoff - Southeast Asia Qualifier 1', 'Southeast Asia', '2026-11-26', '2026-11-30', 'dafi', 'Prize pool: $0'],
    'korea' => ['VCT 2027: Pacific Kickoff - Korea Qualifier', 'Korea', '2026-11-25', '2026-12-06', 'ghian', 'Prize pool: $0'],
    'thai1' => ['VCT 2027: Pacific Kickoff - Thailand Qualifier 1', 'Thailand', '2026-11-26', '2026-11-30', 'dafi', 'Prize pool: $0'],
    'vietnam' => ['VCT 2027: Pacific Kickoff - Vietnam Qualifier', 'Vietnam', '2026-11-26', '2026-11-30', 'dafi', 'Prize pool: TBD'],
    'southasia' => ['VCT 2027: Pacific Kickoff - South Asia Qualifier', 'South Asia', '2026-11-17', '2026-11-29', 'dafi', 'Prize pool: $0'],
    'oceania' => ['VCT 2027: Pacific Kickoff - Oceania Qualifier', 'Oceania', '2026-11-21', '2026-11-29', 'ghian', 'Prize pool: $0'],
    'europe' => ['VCT 2027: EMEA Kickoff - Europe Qualifier Playoffs', 'Europe', '2026-11-25', '2026-12-06', 'ghian', 'Prize pool: $0'],
    'indonesia' => ['VCT 2027: Pacific Kickoff - Indonesia Qualifier', 'Indonesia', '2026-12-01', '2026-12-05', 'dafi', 'Prize pool: $0'],
    'seaplayoffs' => ['VCT 2027: Pacific Kickoff - SEA Qualifier Playoffs', 'Southeast Asia', '2026-12-07', '2026-12-13', 'dafi', 'Prize pool: $0'],
    'redbull' => ['Red Bull Home Ground 2026', 'United States', '2026-12-11', '2026-12-14', 'ghian', 'Prize pool: $100,000'],
    'seoul' => ['Valorant Masters Seoul 2027', 'Seoul, Korea', '2027-02-20', '2027-03-07', 'ghian', 'Prize pool: TBD'],
    'predatorid' => ['Predator League 2027: Indonesia', 'Indonesia', '2026-11-10', '2026-11-22', 'dafi', 'Prize pool: $5,624'],
    'aec' => ['Asia Esports Championship 2026', 'Taiwan', '2026-11-22', '2026-11-28', 'ghian', 'Prize pool: $3,284'],
];
$tournamentId = [];
foreach ($tournaments as $key => [$name, $location, $start, $end, $owner, $prize]) {
    $insertTournament->execute([$name, $location, $start, $end, "$prize\n\nSource: vlr.gg/events", $userId[$owner]]);
    $tournamentId[$key] = (int) $pdo->lastInsertId();
}

$insertMatch = $pdo->prepare(
    'INSERT INTO matches (tournament_id, team1_id, team2_id, stage, best_of, scheduled_at, status, score1, score2)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
// [turnamen, tim 1, tim 2, stage, Bo, jadwal WIB, skor 1, skor 2]. Skor null = belum dimainkan.
$matches = [
    ['sea1', 'Jade Lions', 'MC3D Esports', 'Playoffs – Upper Final', 3, '2026-11-29 14:00', 2, 0],
    ['sea1', "Frankie's Friends", 'Oasis Gaming', 'Playoffs – Lower Round 3', 3, '2026-11-29 17:00', null, null],
    ['thai1', 'GODX', 'Xipto Esports', 'Playoffs – Upper Final', 3, '2026-11-29 15:00', null, null],
    ['vietnam', 'Fancy United Esports', 'Shang', 'Playoffs – Upper Final', 3, '2026-11-29 18:00', null, null],
    ['southasia', 'Revenant XSpark', 'Kryon Esports', 'Playoffs – Upper Semifinals', 3, '2026-11-26 13:30', 2, 0],
    ['southasia', 'Kryon Esports', 'SIGN Esports', 'Playoffs – Lower Round 3', 3, '2026-11-27 16:30', 2, 0],
    ['southasia', 'GodLike Esports', 'Revenant XSpark', 'Playoffs – Upper Final', 3, '2026-11-27 19:30', 0, 2],
    ['southasia', 'GodLike Esports', 'Kryon Esports', 'Playoffs – Lower Final', 5, '2026-11-28 16:30', 1, 3],
    ['southasia', 'Revenant XSpark', 'Kryon Esports', 'Playoffs – Grand Final', 5, '2026-11-29 18:30', null, null],
    ['oceania', 'TROOPERS', 'Finishers', 'Playoffs – Lower Round 1', 3, '2026-11-26 15:00', 0, 2],
    ['oceania', 'MeatZn', 'Finishers', 'Playoffs – Lower Final', 3, '2026-11-28 15:00', 2, 1],
    ['oceania', 'Bonkers', 'MeatZn', 'Playoffs – Grand Final', 5, '2026-11-29 13:00', null, null],
    ['korea', 'Nongshim RedForce', 'For You', 'Playoffs – Upper Quarterfinals', 3, '2026-11-30 15:00', null, null],
    ['korea', 'ToBe Gaming', 'Not Outdone Anywhere', 'Playoffs – Upper Quarterfinals', 3, '2026-11-30 17:00', null, null],
    ['korea', 'VARREL', 'Dplus Esports', 'Playoffs – Upper Quarterfinals', 3, '2026-12-01 13:00', null, null],
    ['korea', 'KIWOOM DRX', '30 Attack', 'Playoffs – Upper Quarterfinals', 3, '2026-12-01 15:00', null, null],
    ['europe', 'Eintracht Frankfurt', 'UCAM Esports Club', 'Swiss Stage – Round 3 (2-0)', 3, '2026-11-27 23:00', 2, 0],
    ['europe', 'CGN Esports', 'F9 EICAR', 'Swiss Stage – Round 4 (2-1)', 3, '2026-11-28 23:00', 2, 0],
    ['europe', 'Barça eSports', 'Joblife', 'Swiss Stage – Round 4 (2-1)', 3, '2026-11-28 23:00', 2, 0],
    ['europe', 'Enterprise Esports', 'GIANTX', 'Swiss Stage – Round 4 (1-2)', 3, '2026-11-29 01:30', 2, 1],
    ['europe', 'Mandatory', 'La Masia', 'Swiss Stage – Round 4 (1-2)', 3, '2026-11-29 01:30', 2, 0],
    ['europe', 'Mandatory', 'Enterprise Esports', 'Swiss Stage – Round 5 (2-2)', 3, '2026-11-29 23:00', null, null],
    ['europe', 'WIP Esports', 'F9 EICAR', 'Swiss Stage – Round 5 (2-2)', 3, '2026-11-29 23:00', null, null],
    ['europe', 'Joblife', 'MIR', 'Swiss Stage – Round 5 (2-2)', 3, '2026-11-30 01:30', null, null],
];
foreach ($matches as [$t, $a, $b, $stage, $bo, $at, $s1, $s2]) {
    $insertMatch->execute([
        $tournamentId[$t], $teamId[$a], $teamId[$b], $stage, $bo, "$at:00",
        $s1 === null ? 'scheduled' : 'completed', $s1, $s2,
    ]);
}

// Urutan penting untuk tests/security_smoke.sh: berita 1–3 milik dafi (3 = draft), berita 4 milik ghian.
$insertNews = $pdo->prepare(
    'INSERT INTO news (author_id, title, body, status, published_at) VALUES (?, ?, ?, ?, ?)'
);
$news = [
    ['dafi', 'ZETA DIVISION adds yatsuka and KEN, brings in coaches Astell and JUNiOR', '2026-11-28 20:00',
        "ZETA DIVISION has announced two new players, yatsuka and KEN, along with two new coaches, Astell and JUNiOR, for the 2027 season.", '795494'],
    ['dafi', 'lucas joins Dragon Ranger Gaming', '2026-11-28 15:00',
        "lucas has joined Dragon Ranger Gaming, his second team in VCT CN.", '795485'],
    ['dafi', 'South Asia Qualifier Grand Final preview: Revenant XSpark vs Kryon Esports', null,
        "This draft is only visible to its author and admins. Open the URL as another user and you get a 404.", null],
    ['ghian', 'VARREL rebuilds with Ash, Jinboong, Raxcal and Jovi', '2026-11-28 19:00',
        "VARREL keeps two players and its head coach, and adds four new faces in a large-scale offseason rebuild.", '795486'],
    ['ghian', 'FNATIC wraps up its rebuild with Minny', '2026-11-28 13:00',
        "Minny completes the new FNATIC roster and reunites with marteen.", '795374'],
    ['dafi', 'GAM Esports enters Valorant with crazyguy', '2026-11-28 12:00',
        "GAM Esports launches its Valorant division by signing crazyguy, who joins his hometown organization.", '795371'],
    ['ghian', 'lukxo and erde depart LOUD as champions', '2026-11-27 18:00',
        "lukxo and erde, the two highest-rated players at Champions Shanghai, have left LOUD.", '795014'],
    ['dafi', 'FNATIC lands valyn as its new IGL', '2026-11-27 10:00',
        "American IGL valyn crosses the Atlantic to join FNATIC.", '794813'],
    ['ghian', 'All Gamers adds Jinggg and Spring', '2026-11-27 09:00',
        "All Gamers brings in two new players, Jinggg and Spring, ahead of 2027.", '794801'],
];
$newsId = [];
foreach ($news as $i => [$author, $title, $publishedAt, $body, $sourceId]) {
    if ($sourceId !== null) {
        $body .= "\n\nSource: vlr.gg/$sourceId";
    }
    $insertNews->execute([$userId[$author], $title, $body, $publishedAt ? 'published' : 'draft', $publishedAt ? "$publishedAt:00" : null]);
    $newsId[$i] = (int) $pdo->lastInsertId();
}

$insertComment = $pdo->prepare('INSERT INTO comments (news_id, user_id, body, created_at) VALUES (?, ?, ?, ?)');
$comments = [
    [0, 'marcel', 'Cannot wait to see KEN and yatsuka play together.', '2026-11-28 21:00:00'],
    [0, 'dafi', 'Pacific Kickoff is going to be stacked next year.', '2026-11-28 21:30:00'],
    [3, 'marcel', 'Huge rebuild, hope VARREL clicks right away.', '2026-11-28 19:45:00'],
];
foreach ($comments as [$n, $user, $body, $at]) {
    $insertComment->execute([$newsId[$n], $userId[$user], $body, $at]);
}

echo "Data demo dibuat (snapshot vlr.gg 29 Nov 2026).\n";
echo "Akun demo: ghian (admin), dafi (editor), marcel (member)\n";
echo "Password akun demo = ADMIN_PASSWORD / EDITOR_PASSWORD / MEMBER_PASSWORD di file .env\n";
