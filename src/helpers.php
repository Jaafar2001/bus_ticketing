<?php
declare(strict_types=1);

function config(string $key): mixed
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config.example.php';
        $local = __DIR__ . '/../config.php';
        if (is_file($local)) {
            $config = array_replace($config, require $local);
        }
        // Lets the tests use their own database.
        if (PHP_SAPI !== 'apache2handler' && getenv('BUS_DB_NAME')) {
            $config['db_name'] = getenv('BUS_DB_NAME');
        }
    }
    return $config[$key];
}

/* ---------- Database ---------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('db_host'), config('db_port'), config('db_name'));
        $pdo = new PDO($dsn, config('db_user'), config('db_pass'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '+01:00', sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function row(string $sql, array $params = []): ?array
{
    return q($sql, $params)->fetch() ?: null;
}

function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function value(string $sql, array $params = []): mixed
{
    return q($sql, $params)->fetchColumn();
}

/** Runs $work in a transaction, retrying when MySQL reports a deadlock. */
function transaction(callable $work): mixed
{
    for ($try = 1; ; $try++) {
        db()->beginTransaction();
        try {
            $result = $work();
            db()->commit();
            return $result;
        } catch (Throwable $ex) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $code = $ex instanceof PDOException ? ($ex->errorInfo[1] ?? 0) : 0;
            if (!in_array($code, [1205, 1213, 1020], true) || $try >= 4) {
                throw $ex;
            }
            usleep(random_int(20, 80) * 1000);
        }
    }
}

function is_duplicate(PDOException $ex): bool
{
    return ($ex->errorInfo[1] ?? 0) === 1062;
}

/* ---------- Output and links ---------- */

function e(mixed $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(int|string|null $naira): string
{
    return '₦' . number_format((int) $naira);
}

function is_https(): bool
{
    return ($_SERVER['HTTPS'] ?? 'off') !== 'off' || str_starts_with((string) config('app_url'), 'https://');
}

function url(string $path = ''): string
{
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $base = preg_replace('#/admin$#', '', $base);
    return rtrim($base, '/') . '/' . $path;
}

function absolute_url(string $path): string
{
    if (config('app_url') !== '') {
        return rtrim(config('app_url'), '/') . '/' . $path;
    }
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $message, string $type = 'good'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function not_found(string $message = 'We could not find that page.'): never
{
    http_response_code(404);
    page_start('Not found');
    echo '<section class="narrow"><h1>Not found</h1><p>' . e($message) . '</p>'
       . '<p><a class="btn" href="' . url() . '">Search for a trip</a></p></section>';
    page_end();
    exit;
}

function clock(string $datetime): string
{
    return date('g:i a', strtotime($datetime));
}

function day(string $datetime): string
{
    return date('D j M Y', strtotime($datetime));
}

function duration(int|string $minutes): string
{
    $h = intdiv((int) $minutes, 60);
    $m = (int) $minutes % 60;
    return trim(($h ? "{$h} hr " : '') . ($m ? "{$m} min" : ''));
}

/* ---------- Input ---------- */

function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function get(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function valid_date(string $date): bool
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

/** Returns a Nigerian number as 0XXXXXXXXXX, or null when it is not valid. */
function clean_phone(string $phone): ?string
{
    $digits = preg_replace('/[\s().-]/', '', $phone);
    $digits = preg_replace('/^(\+?234)0?/', '0', $digits);
    return preg_match('/^0[789]\d{9}$/', $digits) ? $digits : null;
}

function valid_name(string $name): bool
{
    return mb_strlen($name) >= 2 && mb_strlen($name) <= 100;
}

function valid_email(string $email): bool
{
    return strlen($email) <= 150 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

/** True for a POST with a valid form token. Stops the request when the token is wrong. */
function is_post(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return false;
    }
    if (!hash_equals($_SESSION['csrf'] ?? '', post('csrf')) || post('csrf') === '') {
        http_response_code(419);
        page_start('Page expired');
        echo '<section class="narrow"><h1>This page expired</h1><p>Go back, reload the page and try again.</p></section>';
        page_end();
        exit;
    }
    return true;
}

/* ---------- Limiting repeated guesses ---------- */

function attempt_bucket(string $action): string
{
    return hash('sha256', $action . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
}

function too_many_attempts(string $action, int $max = 8): bool
{
    q('DELETE FROM attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
    return (int) value('SELECT COUNT(*) FROM attempts WHERE bucket = ? AND created_at > NOW() - INTERVAL 15 MINUTE',
        [attempt_bucket($action)]) >= $max;
}

function record_attempt(string $action): void
{
    q('INSERT INTO attempts (bucket) VALUES (?)', [attempt_bucket($action)]);
}

/* ---------- Accounts ---------- */

function user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = isset($_SESSION['user_id'])
            ? row('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']])
            : null;
        // Changing a password signs out every other session.
        if ($user && !hash_equals($_SESSION['auth_mark'] ?? '', auth_mark($user))) {
            $user = null;
        }
    }
    return $user;
}

function auth_mark(array $user): string
{
    return hash('sha256', $user['password_hash']);
}

function sign_in(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['auth_mark'] = auth_mark($user);
}

function is_staff(): bool
{
    return in_array(user()['role'] ?? '', ['agent', 'admin'], true);
}

function is_admin(): bool
{
    return (user()['role'] ?? '') === 'admin';
}

function require_login(): array
{
    if (!user()) {
        $in_admin = str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? 'admin/' : '';
        $query = $_SERVER['QUERY_STRING'] ?? '';
        $next = $in_admin . basename($_SERVER['SCRIPT_NAME']) . ($query !== '' ? "?$query" : '');
        redirect('login.php?next=' . urlencode($next));
    }
    return user();
}

function require_staff(bool $admin_only = false): array
{
    $user = require_login();
    if (!is_staff() || ($admin_only && !is_admin())) {
        http_response_code(403);
        page_start('No access');
        echo '<section class="narrow"><h1>You do not have access to this page</h1><p>Ask an administrator to change your role.</p></section>';
        page_end();
        exit;
    }
    return $user;
}

/** Only allows redirects to this site's own pages. */
function safe_next(string $next, string $default): string
{
    return preg_match('#^(admin/)?[a-z-]+\.php(\?[\w=&%.+-]*)?$#', $next) ? $next : $default;
}
