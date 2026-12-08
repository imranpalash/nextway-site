<?php
require dirname(__DIR__) . '/lib/bootstrap.php';
if (session_user('staff')) redirect('/portal/staff/');

$error = '';
$email = '';
if (is_post()) {
    require_csrf();
    $email = normalize_email(post_str('email', 190));
    $res = attempt_login('staff', $email, (string)($_POST['password'] ?? ''));
    if (is_array($res)) {
        if (portal_config()['staff_login_code']) {
            send_login_code($res);
            redirect('/portal/staff/code.php');
        }
        sign_in('staff', (int)$res['id']);
        audit('staff', (int)$res['id'], 'login');
        redirect('/portal/staff/');
    }
    $error = $res;
}

page_header('Staff sign in', 'staff');
?>
<div class="p-auth">
<div class="p-card">
<h1>Staff sign in</h1>
<p class="muted">For Nextway counsellors and admins. Students should use the <a href="/portal/login.php">student sign in</a>.</p>
<?php if ($error): ?><div class="p-flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" novalidate>
<?= csrf_field() ?>
<div class="field"><label for="s-email">Email</label><input id="s-email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>"></div>
<div class="field"><label for="s-pw">Password</label><input id="s-pw" name="password" type="password" autocomplete="current-password" required></div>
<button class="btn btn-blue p-wide" type="submit">Sign in</button>
</form>
<p class="p-alt muted">Forgot your password? Ask an admin to send you a reset link.</p>
</div>
</div>
<?php page_footer();
