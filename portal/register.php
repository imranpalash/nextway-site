<?php
require __DIR__ . '/lib/bootstrap.php';
if (session_user('student')) redirect('/portal/');

$errors = [];
$v = ['name' => '', 'email' => '', 'phone' => ''];
if (is_post()) {
    require_csrf();
    if (!empty($_POST['website'])) redirect('/portal/verify.php'); // honeypot: bots fill every field
    $v = ['name' => post_str('name', 100), 'email' => normalize_email(post_str('email', 190)), 'phone' => post_str('phone', 30)];
    $pw = (string)($_POST['password'] ?? '');
    if ($v['name'] === '') $errors[] = 'Please enter your full name.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (!preg_match('/^\+?[0-9 \-]{8,20}$/', $v['phone'])) $errors[] = 'Please enter a valid mobile number, for example 01712 345678.';
    if ($p = password_problem($pw)) $errors[] = $p;
    if ($pw !== (string)($_POST['password2'] ?? '')) $errors[] = 'The two passwords do not match.';
    if (empty($_POST['privacy'])) $errors[] = 'Please accept the privacy policy.';
    if (!$errors && q_one('SELECT id FROM students WHERE email = ?', [$v['email']])) {
        $errors[] = 'An account with this email already exists. Please sign in, or use "Forgot password".';
    }
    if (!$errors) {
        q('INSERT INTO students (name, email, phone, password_hash, created_at) VALUES (?,?,?,?,?)',
            [$v['name'], $v['email'], $v['phone'], password_hash($pw, PASSWORD_DEFAULT), now()]);
        $student = q_one('SELECT * FROM students WHERE id = ?', [(int)db()->lastInsertId()]);
        audit('student', (int)$student['id'], 'register');
        send_verification_email($student);
        sign_in('student', (int)$student['id']);
        redirect('/portal/verify.php');
    }
}

page_header('Create your account');
?>
<div class="p-auth">
<div class="p-card">
<h1>Create your account</h1>
<p class="muted">Apply to study abroad with Nextway. Fill in your application at your own pace and upload your documents securely.</p>
<?php if ($errors): ?><div class="p-flash error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" novalidate>
<?= csrf_field() ?>
<div class="hp" aria-hidden="true"><label>Leave this empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<div class="field"><label for="r-name">Full name</label><input id="r-name" name="name" autocomplete="name" required maxlength="100" value="<?= e($v['name']) ?>"></div>
<div class="field"><label for="r-email">Email</label><input id="r-email" name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e($v['email']) ?>"></div>
<div class="field"><label for="r-phone">Mobile / WhatsApp</label><input id="r-phone" name="phone" type="tel" autocomplete="tel" required maxlength="30" value="<?= e($v['phone']) ?>"></div>
<div class="field"><label for="r-pw">Password <small class="hint">(at least 8 characters)</small></label><input id="r-pw" name="password" type="password" autocomplete="new-password" required minlength="8"></div>
<div class="field"><label for="r-pw2">Type the password again</label><input id="r-pw2" name="password2" type="password" autocomplete="new-password" required minlength="8"></div>
<label class="check"><input type="checkbox" name="privacy" value="1" required><span>I have read the <a href="/privacy/" target="_blank" rel="noopener">privacy policy</a>.</span></label>
<button class="btn btn-blue p-wide" type="submit">Create account</button>
</form>
<p class="p-alt">Already have an account? <a href="/portal/login.php">Sign in</a></p>
</div>
</div>
<?php page_footer();
