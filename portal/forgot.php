<?php
require __DIR__ . '/lib/bootstrap.php';

$sent = false;
if (is_post()) {
    require_csrf();
    $email = normalize_email(post_str('email', 190));
    $s = q_one('SELECT * FROM students WHERE email = ?', [$email]);
    if ($s) {
        $recent = q_val("SELECT COUNT(*) FROM tokens WHERE user_type = 'student' AND user_id = ? AND purpose = 'reset' AND created_at > ?",
            [$s['id'], date('Y-m-d H:i:s', time() - 3600)]);
        if ((int)$recent < 3) {
            $token = create_token('student', (int)$s['id'], 'reset', 60);
            send_mail($s['email'], 'Reset your Nextway portal password',
                "Hello {$s['name']},\n\nUse this link to choose a new password:\n\n" . abs_url('/portal/reset.php?token=' . $token)
                . "\n\nThe link works once, for 1 hour. If you did not ask for this, you can ignore this email; your password has not changed.");
        }
    }
    $sent = true; // same answer either way, so nobody can test which emails have accounts
}

page_header('Forgot password');
?>
<div class="p-auth">
<div class="p-card">
<h1>Forgot your password?</h1>
<?php if ($sent): ?>
<p>If an account exists for that email, we have sent a link to reset the password. It works for 1 hour.</p>
<p><a href="/portal/login.php">Back to sign in</a></p>
<?php else: ?>
<p class="muted">Enter the email you signed up with and we will send you a reset link.</p>
<form method="post" novalidate>
<?= csrf_field() ?>
<div class="field"><label for="fp-email">Email</label><input id="fp-email" name="email" type="email" autocomplete="email" required></div>
<button class="btn btn-blue p-wide" type="submit">Send reset link</button>
</form>
<?php endif; ?>
</div>
</div>
<?php page_footer();
