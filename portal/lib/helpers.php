<?php
declare(strict_types=1);

/** HTML-escape for output. Every value printed into a page goes through this. */
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function redirect(string $path): void
{
    header('Location: ' . $path, true, 303);
    exit;
}

function post_str(string $key, int $max = 255): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) return '';
    return mb_substr(trim($v), 0, $max);
}

function get_str(string $key, int $max = 100): string
{
    $v = $_GET[$key] ?? '';
    if (!is_string($v)) return '';
    return mb_substr(trim($v), 0, $max);
}

function normalize_email(string $email): string
{
    return mb_strtolower(trim($email));
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. Stops forged form posts from other sites. */
function require_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(400);
        exit('This form has expired. Please go back, reload the page and try again.');
    }
}

/* ---------- Tokens (email verification, password reset) ---------- */

function create_token(string $userType, int $userId, string $purpose, int $minutes): string
{
    $raw = bin2hex(random_bytes(32));
    q('UPDATE tokens SET used_at = ? WHERE user_type = ? AND user_id = ? AND purpose = ? AND used_at IS NULL',
        [now(), $userType, $userId, $purpose]);
    q('INSERT INTO tokens (user_type, user_id, purpose, token_hash, expires_at, created_at) VALUES (?,?,?,?,?,?)',
        [$userType, $userId, $purpose, hash('sha256', $raw), date('Y-m-d H:i:s', time() + $minutes * 60), now()]);
    return $raw;
}

/** Returns the token row if valid and unused; marks it used when $consume is true. */
function check_token(string $raw, string $purpose, bool $consume): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $raw)) return null;
    $row = q_one('SELECT * FROM tokens WHERE token_hash = ? AND purpose = ? AND used_at IS NULL',
        [hash('sha256', $raw), $purpose]);
    if (!$row || strtotime($row['expires_at']) < time()) return null;
    if ($consume) q('UPDATE tokens SET used_at = ? WHERE id = ?', [now(), $row['id']]);
    return $row;
}

function abs_url(string $path): string
{
    return rtrim(portal_config()['base_url'], '/') . $path;
}

function fmt_date(?string $dt, bool $withTime = false): string
{
    if (!$dt) return '';
    $t = strtotime($dt);
    return $withTime ? date('j M Y, g:i a', $t) : date('j M Y', $t);
}

function fmt_bytes(int $b): string
{
    if ($b >= 1048576) return number_format($b / 1048576, 1) . ' MB';
    return max(1, (int)round($b / 1024)) . ' KB';
}
