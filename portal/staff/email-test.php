<?php
/** Admin: send a test email to check that the server delivers portal mail. */
require dirname(__DIR__) . '/lib/bootstrap.php';
$admin = require_staff('admin');
$c = portal_config();

$result = null;
$to = $admin['email'];
if (is_post()) {
    require_csrf();
    $to = normalize_email(post_str('to', 190));
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $result = [false, 'Please enter a valid email address.'];
    } else {
        $ok = send_mail($to, 'Nextway portal test email', "Hello,\n\nThis is a test email from the Nextway student portal, sent at " . date('j M Y, g:i a') . ".\n\nIf you can read this, portal emails are working.");
        audit('staff', (int)$admin['id'], 'email_test', null, $to);
        $result = $ok
            ? [true, "The server accepted the email for $to. If it does not arrive within 5 minutes, check the spam folder, then cPanel → Track Delivery."]
            : [false, 'The server refused to send the email. Check that PHP mail is enabled for your hosting account, or contact Namecheap support.'];
    }
}

page_header('Test email', 'staff', $admin);
?>
<div class="p-head"><div><span class="kicker">Admin</span><h1>Test email</h1>
<p class="muted">Sends one email the same way the portal sends verification, password and status emails. From: <b><?= e($c['from_email']) ?></b></p></div></div>
<?php if ($result): ?><div class="p-flash <?= $result[0] ? 'success' : 'error' ?>" role="status"><?= e($result[1]) ?></div><?php endif; ?>
<form method="post" class="p-card p-narrow">
<?= csrf_field() ?>
<div class="field"><label for="t-to">Send a test email to</label><input id="t-to" name="to" type="email" required value="<?= e($to) ?>"></div>
<button class="btn btn-blue" type="submit">Send test email</button>
<p class="hint">Try a Gmail address and your office address. A message that arrives in spam still means deliverability needs fixing (see README → Emails not arriving).</p>
</form>
<?php page_footer();
