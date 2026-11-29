<?php
declare(strict_types=1);

// Escape untuk konteks HTML body maupun attribute (ENT_QUOTES ikut meng-escape ' dan ").
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Hanya dipanggil dengan path internal yang ditulis di code, tidak pernah dari input user (open redirect).
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token'] ?? '') . '">';
}

// Input dari client bisa berupa array (mis. title[]=x), jadi pastikan tipenya string dulu.
function input_str(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function input_int(array $source, string $key): ?int
{
    $value = $source[$key] ?? null;
    if (!is_string($value)) {
        return null;
    }
    $int = filter_var($value, FILTER_VALIDATE_INT);
    return $int === false ? null : $int;
}

function length_between(string $value, int $min, int $max): bool
{
    $length = mb_strlen($value);
    return $length >= $min && $length <= $max;
}

function is_valid_date(string $value, string $format): bool
{
    $date = DateTime::createFromFormat($format, $value);
    return $date !== false && $date->format($format) === $value;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $db = $GLOBALS['config']['db'];
        $pdo = new PDO(
            "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4",
            $db['user'],
            $db['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Prepared statement asli dari MySQL: query dan data dikirim terpisah.
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}

// Semua query lewat sini. Nilai dari user SELALU masuk sebagai parameter (?), tidak pernah disambung ke SQL.
function db_run(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    foreach (array_values($params) as $i => $value) {
        $type = match (true) {
            is_int($value) => PDO::PARAM_INT,
            $value === null => PDO::PARAM_NULL,
            default => PDO::PARAM_STR,
        };
        $stmt->bindValue($i + 1, $value, $type);
    }
    $stmt->execute();
    return $stmt;
}

function db_one(string $sql, array $params = []): ?array
{
    $row = db_run($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_all(string $sql, array $params = []): array
{
    return db_run($sql, $params)->fetchAll();
}

function render_error(int $status, string $message): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    $pageTitle = 'Error ' . $status;
    require ROOT . '/templates/header.php';
    echo '<section class="card error-page"><h1>' . $status . '</h1><p>' . e($message) . '</p>'
        . '<a class="btn" href="/">Kembali ke beranda</a></section>';
    require ROOT . '/templates/footer.php';
    exit;
}

function format_datetime(?string $value, string $format = 'd M Y, H:i'): string
{
    return $value ? date($format, strtotime($value)) : '-';
}

// Isi berita adalah plain text: di-escape dulu, baru baris kosong diubah jadi <p>.
// Urutan ini penting. Tag HTML dari penulis tidak pernah sampai ke browser sebagai HTML.
function article_body_html(string $text): string
{
    $html = '';
    foreach (preg_split('/\R{2,}/', trim($text)) as $paragraph) {
        $html .= '<p>' . nl2br(e($paragraph)) . '</p>';
    }
    return $html;
}

// Cuplikan dari paragraf pertama saja (baris "Source: ..." di akhir berita tidak ikut).
// Hasilnya tetap teks biasa, di-escape saat ditampilkan.
function excerpt(string $text, int $length = 150): string
{
    $text = preg_replace('/\s+/', ' ', preg_split('/\R{2,}/', trim($text))[0]);
    return mb_strlen($text) > $length ? mb_substr($text, 0, $length) . '…' : $text;
}

function image_url(string $filename): string
{
    return '/image.php?f=' . rawurlencode($filename);
}

function tournament_status(array $tournament): string
{
    $today = date('Y-m-d');
    if ($tournament['start_date'] > $today) {
        return 'Upcoming';
    }
    return $tournament['end_date'] < $today ? 'Completed' : 'Ongoing';
}

// Kode negara ISO 3166-1 alpha-2. Sekaligus whitelist untuk input negara tim.
const COUNTRIES = [
    'ID' => 'Indonesia', 'PH' => 'Philippines', 'TH' => 'Thailand', 'SG' => 'Singapore',
    'MY' => 'Malaysia', 'VN' => 'Vietnam', 'KH' => 'Cambodia', 'MM' => 'Myanmar',
    'JP' => 'Japan', 'KR' => 'South Korea', 'CN' => 'China', 'TW' => 'Taiwan',
    'IN' => 'India', 'AU' => 'Australia', 'US' => 'United States', 'BR' => 'Brazil',
    'TR' => 'Türkiye', 'GB' => 'United Kingdom', 'FR' => 'France', 'DE' => 'Germany',
    'NZ' => 'New Zealand', 'CZ' => 'Czechia', 'RU' => 'Russia', 'ES' => 'Spain',
    // Bukan negara, tapi vlr.gg memakai label ini untuk tim multinasional Eropa.
    'EU' => 'Europe',
];

function country_badge(string $code): string
{
    return '<span class="cc" title="' . e(COUNTRIES[$code] ?? $code) . '">' . e($code) . '</span>';
}

const MATCH_SELECT = 'SELECT m.*, t1.name AS team1_name, t1.short_name AS team1_short,
        t2.name AS team2_name, t2.short_name AS team2_short, tr.name AS tournament_name
    FROM matches m
    JOIN teams t1 ON t1.id = m.team1_id
    JOIN teams t2 ON t2.id = m.team2_id
    JOIN tournaments tr ON tr.id = m.tournament_id';
