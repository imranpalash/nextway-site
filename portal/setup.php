<?php
/**
 * One-time setup: creates the first admin account.
 * It refuses to run once any staff account exists, so it cannot be used again.
 */
require __DIR__ . '/lib/bootstrap.php';

try {
    $count = (int)q_val('SELECT COUNT(*) FROM staff');
} catch (PDOException $ex) {
    // Say which part is wrong, without printing the server's raw error (it can contain names and paths).
    $num = (int)($ex->errorInfo[1] ?? 0) ?: (int)$ex->getCode();
    $raw = $ex->getMessage();
    if ($num === 1045 || stripos($raw, 'Access denied for user') !== false && stripos($raw, 'to database') === false) {
        $why = 'The database <b>user name or password</b> is wrong. Check <code>db_user</code> and <code>db_pass</code> in the settings file. Both the database and the user names start with your cPanel username, for example <code>abcd1234_portal</code>. If unsure, set a new password (letters and numbers only) in cPanel → MySQL Databases → Current Users.';
    } elseif ($num === 1044 || stripos($raw, 'to database') !== false) {
        // MySQL gives this same answer for a misspelt database name, so both causes are named.
        $why = 'The user name and password are right, but the user <b>cannot open that database</b>. Either the <b>database name</b> after <code>dbname=</code> is misspelt (copy it exactly from cPanel → MySQL Databases → Current Databases), or <b>the user is not attached to it</b> (Add User to Database, pick both, then tick ALL PRIVILEGES).';
    } elseif ($num === 1049 || stripos($raw, 'Unknown database') !== false) {
        $why = 'The <b>database name</b> after <code>dbname=</code> in the settings file does not exist. Copy it exactly from cPanel → MySQL Databases → Current Databases.';
    } elseif ($num === 1146 || stripos($raw, "doesn't exist") !== false || stripos($raw, 'no such table') !== false) {
        $why = 'The database connection works, but <b>the tables are missing</b>. In phpMyAdmin, click the portal database on the left, then Import <code>portal/sql/schema.mysql.sql</code>.';
    } elseif ($num === 2002 || $num === 2005 || stripos($raw, 'connect') !== false) {
        $why = 'The portal <b>cannot reach the database server</b>. Keep <code>host=localhost</code> in <code>db_dsn</code>.';
    } else {
        $why = 'The database gave an unexpected error (code ' . e((string)$num) . '). Check the database details in the settings file.';
    }
    page_header('Setup');
    echo '<div class="p-auth"><div class="p-card"><h1>Database not ready</h1><p>' . $why . '</p><p class="muted">Save the settings file, then reload this page. No redeploy is needed.</p></div></div>';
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
