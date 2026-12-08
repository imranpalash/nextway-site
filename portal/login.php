<?php
require __DIR__ . '/lib/bootstrap.php';
if (session_user('student')) redirect('/portal/');

$error = '';
$email = '';
if (is_post()) {
    require_csrf();
    $email = normalize_email(post_str('email', 190));
    $res = attempt_login('students', $email, (string)($_POST['password'] ?? ''));
    if (is_array($res)) {
        sign_in('student', (int)$res['id']);
        audit('student', (int)$res['id'], 'login');
        redirect('/portal/');
    }
    $error = $res;
}

page_header('Sign in');
?>
<div class="p-auth">
<div class="p-card">
<h1>Student sign in</h1>
<p class="muted">Sign in to continue your application and upload documents.</p>
<?php if ($error): ?><div class="p-flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" novalidate>
<?= csrf_field() ?>
<div class="field"><label for="l-email">Email</label><input id="l-email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>"></div>
<div class="field"><label for="l-pw">Password</label><input id="l-pw" name="password" type="password" autocomplete="current-password" required></div>
<button class="btn btn-blue p-wide" type="submit">Sign in</button>
</form>
<p class="p-alt"><a href="/portal/forgot.php">Forgot your password?</a></p>
<p class="p-alt">New here? <a href="/portal/register.php">Create an account</a></p>
</div>
</div>
<?php page_footer();
