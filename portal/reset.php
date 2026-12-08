<?php
require __DIR__ . '/lib/bootstrap.php';

$token = is_post() ? post_str('token', 64) : get_str('token', 64);
$t = check_token($token, 'reset', false);
$error = '';
if ($t && is_post()) {
    require_csrf();
    $pw = (string)($_POST['password'] ?? '');
    if ($p = password_problem($pw)) $error = $p;
    elseif ($pw !== (string)($_POST['password2'] ?? '')) $error = 'The two passwords do not match.';
    else {
        check_token($token, 'reset', true);
        $table = $t['user_type'] === 'staff' ? 'staff' : 'students';
        q("UPDATE $table SET password_hash = ? WHERE id = ?", [password_hash($pw, PASSWORD_DEFAULT), $t['user_id']]);
        if ($table === 'students') q('UPDATE students SET email_verified_at = COALESCE(email_verified_at, ?) WHERE id = ?', [now(), $t['user_id']]);
        audit($t['user_type'], (int)$t['user_id'], 'password_reset');
        sign_out();
        portal_session_start();
        flash('success', 'Your password has been changed. Please sign in.');
        redirect($table === 'staff' ? '/portal/staff/login.php' : '/portal/login.php');
    }
}

page_header('Choose a new password');
?>
<div class="p-auth">
<div class="p-card">
<?php if (!$t): ?>
<h1>This link has expired</h1>
<p>Reset links work once, for 1 hour. <a href="/portal/forgot.php">Ask for a new one</a>.</p>
<?php else: ?>
<h1>Choose a new password</h1>
<?php if ($error): ?><div class="p-flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" novalidate>
<?= csrf_field() ?>
<input type="hidden" name="token" value="<?= e($token) ?>">
<div class="field"><label for="rp-pw">New password <small class="hint">(at least 8 characters)</small></label><input id="rp-pw" name="password" type="password" autocomplete="new-password" required minlength="8"></div>
<div class="field"><label for="rp-pw2">Type it again</label><input id="rp-pw2" name="password2" type="password" autocomplete="new-password" required minlength="8"></div>
<button class="btn btn-blue p-wide" type="submit">Save new password</button>
</form>
<?php endif; ?>
</div>
</div>
<?php page_footer();
