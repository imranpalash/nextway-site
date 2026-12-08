<?php
require dirname(__DIR__) . '/lib/bootstrap.php';
if (session_user('staff')) redirect('/portal/staff/');
if (empty($_SESSION['pending_staff'])) redirect('/portal/staff/login.php');

$error = '';
if (is_post()) {
    require_csrf();
    $res = check_login_code(preg_replace('/\s+/', '', post_str('code', 20)));
    if (is_array($res)) {
        sign_in('staff', (int)$res['id']);
        audit('staff', (int)$res['id'], 'login');
        redirect('/portal/staff/');
    }
    if ($res === 'expired') {
        flash('error', 'The sign-in code has expired or was entered wrongly too many times. Please sign in again.');
        redirect('/portal/staff/login.php');
    }
    $error = $res;
}

page_header('Enter your sign-in code', 'staff');
?>
<div class="p-auth">
<div class="p-card">
<h1>Check your email</h1>
<p class="muted">We have emailed you a 6-digit sign-in code. It works for 10 minutes.</p>
<?php if ($error): ?><div class="p-flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" novalidate>
<?= csrf_field() ?>
<div class="field"><label for="c-code">Sign-in code</label><input id="c-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" required autofocus></div>
<button class="btn btn-blue p-wide" type="submit">Sign in</button>
</form>
<p class="p-alt"><a href="/portal/staff/login.php">Start again</a></p>
</div>
</div>
<?php page_footer();
