<?php
require __DIR__ . '/lib/bootstrap.php';

// 1. Clicked the link in the email
$token = get_str('token', 64);
if ($token !== '') {
    $t = check_token($token, 'verify', true);
    if ($t && $t['user_type'] === 'student') {
        q('UPDATE students SET email_verified_at = COALESCE(email_verified_at, ?) WHERE id = ?', [now(), $t['user_id']]);
        audit('student', (int)$t['user_id'], 'verify_email');
        flash('success', 'Thank you, your email is confirmed. You can now start your application.');
        redirect(session_user('student') ? '/portal/' : '/portal/login.php');
    }
    page_header('Link expired');
    echo '<div class="p-auth"><div class="p-card"><h1>This link has expired</h1><p>Confirmation links work once and for 48 hours. Sign in and we will send you a new one.</p><a class="btn btn-blue" href="/portal/login.php">Sign in</a></div></div>';
    page_footer();
    exit;
}

// 2. Signed in but not confirmed yet
$student = require_student(false);
if ($student['email_verified_at']) redirect('/portal/');
if (is_post()) {
    require_csrf();
    $recent = q_val("SELECT COUNT(*) FROM tokens WHERE user_type = 'student' AND user_id = ? AND purpose = 'verify' AND created_at > ?",
        [$student['id'], date('Y-m-d H:i:s', time() - 600)]);
    if ((int)$recent >= 3) {
        flash('error', 'We have sent several emails already. Please wait 10 minutes, and check your spam folder.');
    } else {
        send_verification_email($student);
        flash('success', 'We have sent a new confirmation email.');
    }
    redirect('/portal/verify.php');
}

page_header('Confirm your email', 'student', $student);
?>
<div class="p-auth">
<div class="p-card">
<h1>Check your email</h1>
<p>We sent a confirmation link to <b><?= e($student['email']) ?></b>. Click it to start your application.</p>
<p class="muted">Not there after a few minutes? Check your spam or promotions folder, or send it again.</p>
<form method="post"><?= csrf_field() ?><button class="btn btn-outline" type="submit">Send the email again</button></form>
</div>
</div>
<?php page_footer();
