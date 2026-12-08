<?php
/**
 * One-time setup: creates the first admin account.
 * It refuses to run once any staff account exists, so it cannot be used again.
 */
require __DIR__ . '/lib/bootstrap.php';

try {
    $count = (int)q_val('SELECT COUNT(*) FROM staff');
} catch (PDOException $ex) {
    page_header('Setup');
    echo '<div class="p-auth"><div class="p-card"><h1>Database not ready</h1><p>Import <code>portal/sql/schema.mysql.sql</code> in phpMyAdmin first, and check the database details in the portal config file.</p></div></div>';
    page_footer();
    exit;
}
if ($count > 0) {
    http_response_code(404);
    exit('Not found.');
}

$errors = [];
if (is_post()) {
    require_csrf();
    $name = post_str('name', 100);
    $email = normalize_email(post_str('email', 190));
    $pw = (string)($_POST['password'] ?? '');
    if ($name === '') $errors[] = 'Enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (mb_strlen($pw) < 12) $errors[] = 'Use at least 12 characters for the admin password.';
    if (!$errors) {
        storage_root(); // creates the upload folder and its protection file
        q('INSERT INTO staff (name, email, password_hash, role, office, active, created_at) VALUES (?,?,?,?,?,1,?)',
            [$name, $email, password_hash($pw, PASSWORD_DEFAULT), 'admin', '', now()]);
        audit('staff', (int)db()->lastInsertId(), 'setup_admin');
        flash('success', 'Admin account created. Please sign in.');
        redirect('/portal/staff/login.php');
    }
}

page_header('Set up the portal', 'staff');
?>
<div class="p-auth">
<div class="p-card">
<h1>Create the admin account</h1>
<p class="muted">This page works only once. After this, add other staff from <b>Staff accounts</b>.</p>
<?php if ($errors): ?><div class="p-flash error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" novalidate>
<?= csrf_field() ?>
<div class="field"><label for="a-name">Your name</label><input id="a-name" name="name" required></div>
<div class="field"><label for="a-email">Email</label><input id="a-email" name="email" type="email" required></div>
<div class="field"><label for="a-pw">Password (at least 12 characters)</label><input id="a-pw" name="password" type="password" autocomplete="new-password" required minlength="12"></div>
<button class="btn btn-blue p-wide" type="submit">Create admin</button>
</form>
</div>
</div>
<?php page_footer();
