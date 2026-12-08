<?php
/**
 * Friends Empire — JSON API (no database).
 * Developed by Logikaal Technologies.
 *
 * Public:  GET  api.php?action=state   (everything the site shows)
 *          GET  api.php?action=live    (live score only, polled every 3s)
 * Admin:   POST api.php?action=login | logout
 *          POST api.php?action=save_live | save_players | save_fixtures | save_points
 *          POST api.php?action=upload_photo (multipart) | delete_photo
 * Admin writes need the session cookie plus the X-CSRF-Token header returned by login.
 */
declare(strict_types=1);

session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    out(['error' => 'config.php missing: copy config.example.php to config.php and set a password'], 500);
}
require $configFile;

const DATA_DIR   = __DIR__ . '/data';
const UPLOAD_DIR = __DIR__ . '/uploads';
const MAX_PHOTO_BYTES = 5 * 1024 * 1024;

const SCHEMAS = [
    'players'  => ['name', 'role', 'jersey'],
    'fixtures' => ['date', 'opponent', 'venue', 'result'],
    'points'   => ['team', 'played', 'won', 'lost', 'points', 'nrr'],
];
const LIVE_KEYS = ['teamA', 'teamB', 'scoreA', 'oversA', 'scoreB', 'oversB', 'batting', 'status', 'note'];

function out(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function readJson(string $name, array $default = []): array
{
    $file = DATA_DIR . "/$name.json";
    if (!is_file($file)) {
        return $default;
    }
    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) ? $data : $default;
}

function writeJson(string $name, array $data): void
{
    if (!is_dir(DATA_DIR) && !mkdir(DATA_DIR, 0755, true)) {
        out(['error' => 'Cannot create data/ folder'], 500);
    }
    $file = DATA_DIR . "/$name.json";
    $tmp  = $file . '.tmp';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if (file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $file)) {
        out(['error' => 'Cannot write data/' . $name . '.json (check folder permissions)'], 500);
    }
}

function clean(mixed $value, int $max = 120): string
{
    $s = is_scalar($value) ? trim((string) $value) : '';
    return mb_substr($s, 0, $max);
}

function body(): array
{
    $data = json_decode((string) file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function isAdmin(): bool
{
    return !empty($_SESSION['admin']);
}

function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        out(['error' => 'POST only'], 405);
    }
}

function requireAdmin(): void
{
    requirePost();
    if (!isAdmin()) {
        out(['error' => 'Not logged in'], 401);
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        out(['error' => 'Invalid session token, please log in again'], 403);
    }
}

$action = (string) ($_GET['action'] ?? 'state');

switch ($action) {
    case 'live':
        out(['live' => readJson('live')]);

    case 'state':
        out([
            'live'     => readJson('live'),
            'players'  => readJson('players'),
            'fixtures' => readJson('fixtures'),
            'points'   => readJson('points'),
            'photos'   => readJson('photos'),
            'admin'    => isAdmin(),
            'csrf'     => isAdmin() ? $_SESSION['csrf'] : null,
        ]);

    case 'login':
        requirePost();
        $password = (string) (body()['password'] ?? '');
        $expected = defined('ADMIN_PASSWORD') ? (string) ADMIN_PASSWORD : '';
        if ($expected === '' || $expected === 'change-me') {
            out(['error' => 'Set ADMIN_PASSWORD in config.php first'], 500);
        }
        if (!hash_equals($expected, $password)) {
            sleep(1); // slow down guessing
            out(['error' => 'Wrong password'], 401);
        }
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['csrf']  = bin2hex(random_bytes(16));
        out(['ok' => true, 'csrf' => $_SESSION['csrf']]);

    case 'logout':
        requirePost();
        $_SESSION = [];
        session_destroy();
        out(['ok' => true]);

    case 'save_live':
        requireAdmin();
        $in   = body();
        $live = [];
        foreach (LIVE_KEYS as $k) {
            $live[$k] = clean($in[$k] ?? '', $k === 'note' ? 200 : 60);
        }
        if (!in_array($live['batting'], ['A', 'B'], true)) {
            $live['batting'] = 'A';
        }
        if (!in_array($live['status'], ['upcoming', 'live', 'finished'], true)) {
            $live['status'] = 'upcoming';
        }
        $live['updated'] = time();
        writeJson('live', $live);
        out(['ok' => true, 'live' => $live]);

    case 'save_players':
    case 'save_fixtures':
    case 'save_points':
        requireAdmin();
        $name = substr($action, 5);
        $rows = body()['rows'] ?? [];
        $clean = [];
        foreach (array_slice(is_array($rows) ? $rows : [], 0, 200) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $item = [];
            foreach (SCHEMAS[$name] as $k) {
                $item[$k] = clean($row[$k] ?? '');
            }
            if (implode('', $item) !== '') {
                $clean[] = $item;
            }
        }
        writeJson($name, $clean);
        out(['ok' => true, 'rows' => $clean]);

    case 'upload_photo':
        requireAdmin();
        $file = $_FILES['photo'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            out(['error' => 'Upload failed (file too big for the server, or none chosen)'], 400);
        }
        if ($file['size'] > MAX_PHOTO_BYTES) {
            out(['error' => 'Photo must be 5 MB or smaller'], 400);
        }
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $info  = @getimagesize($file['tmp_name']);
        $mime  = $info['mime'] ?? '';
        if (!isset($types[$mime])) {
            out(['error' => 'Only JPG, PNG, WEBP or GIF images are allowed'], 400);
        }
        if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
            out(['error' => 'Cannot create uploads/ folder'], 500);
        }
        $name = bin2hex(random_bytes(8)) . '.' . $types[$mime];
        if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
            out(['error' => 'Cannot save photo (check uploads/ permissions)'], 500);
        }
        $photos = readJson('photos');
        array_unshift($photos, ['file' => $name, 'caption' => clean($_POST['caption'] ?? '', 200), 'time' => time()]);
        writeJson('photos', $photos);
        out(['ok' => true, 'photos' => $photos]);

    case 'delete_photo':
        requireAdmin();
        $target = basename((string) (body()['file'] ?? ''));
        $photos = readJson('photos');
        $kept   = array_values(array_filter($photos, fn($p) => ($p['file'] ?? '') !== $target));
        if ($target !== '' && count($kept) !== count($photos)) {
            @unlink(UPLOAD_DIR . '/' . $target);
            writeJson('photos', $kept);
        }
        out(['ok' => true, 'photos' => $kept]);

    default:
        out(['error' => 'Unknown action'], 404);
}
