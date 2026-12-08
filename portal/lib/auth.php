<?php
declare(strict_types=1);

function portal_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('nwportal');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/portal/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

/** Start a fresh session id for a signed-in user (stops session fixation). */
function sign_in(string $type, int $id): void
{
    session_regenerate_id(true);
    $_SESSION = ['user_type' => $type, 'user_id' => $id, 'last_seen' => time(), 'csrf' => bin2hex(random_bytes(32))];
    $table = $type === 'staff' ? 'staff' : 'students';
    q("UPDATE $table SET last_login_at = ? WHERE id = ?", [now(), $id]);
}

function sign_out(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    session_destroy();
}

function session_user(string $type): ?array
{
    if (($_SESSION['user_type'] ?? '') !== $type || empty($_SESSION['user_id'])) return null;
    $idle = portal_config()[$type === 'staff' ? 'staff_idle_minutes' : 'student_idle_minutes'] * 60;
    if (time() - (int)($_SESSION['last_seen'] ?? 0) > $idle) {
        sign_out();
        portal_session_start();
        flash('info', 'You were signed out after a period of inactivity. Please sign in again.');
        return null;
    }
    $_SESSION['last_seen'] = time();
    if ($type === 'staff') {
        $u = q_one('SELECT * FROM staff WHERE id = ? AND active = 1', [(int)$_SESSION['user_id']]);
    } else {
        $u = q_one('SELECT * FROM students WHERE id = ?', [(int)$_SESSION['user_id']]);
    }
    if (!$u) { sign_out(); portal_session_start(); }
    return $u ?: null;
}

function require_student(bool $mustBeVerified = true): array
{
    $u = session_user('student');
    if (!$u) redirect('/portal/login.php');
    if ($mustBeVerified && !$u['email_verified_at']) redirect('/portal/verify.php');
    return $u;
}

function require_staff(?string $role = null): array
{
    $u = session_user('staff');
    if (!$u) redirect('/portal/staff/login.php');
    if ($role && $u['role'] !== $role) {
        http_response_code(403);
        exit('Only an admin can open this page.');
    }
    return $u;
}

/* ---------- Brute-force protection ---------- */

function throttle_key(string $scope, string $email): string
{
    return hash('sha256', $scope . '|' . normalize_email($email) . '|' . client_ip());
}

/** Minutes left on a lock, or 0 if sign-in is allowed. */
function throttle_locked(string $key): int
{
    $row = q_one('SELECT locked_until FROM login_throttle WHERE throttle_key = ?', [$key]);
    if (!$row || !$row['locked_until']) return 0;
    $left = strtotime($row['locked_until']) - time();
    return $left > 0 ? (int)ceil($left / 60) : 0;
}

function throttle_fail(string $key): void
{
    $c = portal_config();
    $row = q_one('SELECT failures, locked_until FROM login_throttle WHERE throttle_key = ?', [$key]);
    if (!$row) {
        q('INSERT INTO login_throttle (throttle_key, failures, updated_at) VALUES (?,?,?)', [$key, 1, now()]);
        return;
    }
    $failures = (int)$row['failures'] + 1;
    if ($row['locked_until'] && strtotime($row['locked_until']) <= time()) $failures = 1; // lock expired: start over
    $lock = $failures >= $c['login_max_attempts'] ? date('Y-m-d H:i:s', time() + $c['login_lock_minutes'] * 60) : null;
    q('UPDATE login_throttle SET failures = ?, locked_until = ?, updated_at = ? WHERE throttle_key = ?', [$failures, $lock, now(), $key]);
}

function throttle_clear(string $key): void
{
    q('DELETE FROM login_throttle WHERE throttle_key = ?', [$key]);
}

/**
 * Shared sign-in check. Returns the user row or an error message.
 * Always runs password_verify so response time does not reveal whether an email exists.
 */
function attempt_login(string $table, string $email, string $password)
{
    $key = throttle_key($table, $email);
    $mins = throttle_locked($key);
    if ($mins > 0) return "Too many failed attempts. Please try again in $mins minute" . ($mins === 1 ? '' : 's') . '.';
    $u = q_one("SELECT * FROM $table WHERE email = ?", [normalize_email($email)]);
    $hash = $u['password_hash'] ?? '$2y$10$4J7OVFPDhmmKm2Q.9Pf0euOsjm9/uY6cBvz/CNkZK0ozhVjVbRAKe'; // dummy hash: same work when the email does not exist
    $ok = password_verify($password, $hash);
    if (!$u || !$ok || ($table === 'staff' && !(int)$u['active'])) {
        throttle_fail($key);
        return 'That email and password do not match. Please try again.';
    }
    throttle_clear($key);
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        q("UPDATE $table SET password_hash = ? WHERE id = ?", [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    return $u;
}

function password_problem(string $pw): ?string
{
    if (mb_strlen($pw) < 8) return 'Your password needs at least 8 characters.';
    if (mb_strlen($pw) > 200) return 'That password is too long.';
    return null;
}

/* ---------- Staff sign-in code (second step, optional) ---------- */

function send_login_code(array $staff): void
{
    session_regenerate_id(true);
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    // The code lives only in this browser's session, hashed; a new sign-in replaces it.
    $_SESSION['pending_staff'] = ['id' => (int)$staff['id'], 'code_hash' => password_hash($code, PASSWORD_DEFAULT), 'expires' => time() + 600, 'tries' => 0];
    audit('staff', (int)$staff['id'], 'login_code_sent');
    send_mail($staff['email'], "Your Nextway staff sign-in code: $code",
        "Hello {$staff['name']},\n\nYour sign-in code is: $code\n\nIt works for 10 minutes. If you did not just sign in, change your password and tell your admin.");
}

/** Returns the staff row when the code is right, or an error message. */
function check_login_code(string $code)
{
    $p = $_SESSION['pending_staff'] ?? null;
    if (!$p || $p['expires'] < time()) { unset($_SESSION['pending_staff']); return 'expired'; }
    if ($p['tries'] >= 5) { unset($_SESSION['pending_staff']); return 'expired'; }
    $_SESSION['pending_staff']['tries']++;
    if (!preg_match('/^\d{6}$/', $code) || !password_verify($code, $p['code_hash'])) {
        audit('staff', $p['id'], 'login_code_failed');
        return 'That code is not right. Please check the latest email and try again.';
    }
    unset($_SESSION['pending_staff']);
    $u = q_one('SELECT * FROM staff WHERE id = ? AND active = 1', [$p['id']]);
    return $u ?: 'expired';
}
