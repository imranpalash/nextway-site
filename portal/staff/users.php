<?php
require dirname(__DIR__) . '/lib/bootstrap.php';
$admin = require_staff('admin');

$newPassword = null;
if (is_post()) {
    require_csrf();
    $action = post_str('action', 20);
    if ($action === 'add') {
        $name = post_str('name', 100);
        $email = normalize_email(post_str('email', 190));
        $role = post_str('role', 20) === 'admin' ? 'admin' : 'counsellor';
        $office = in_array(post_str('office', 40), OFFICES, true) ? post_str('office', 40) : '';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Please enter a name and a valid email.');
        } elseif (q_one('SELECT id FROM staff WHERE email = ?', [$email])) {
            flash('error', 'A staff account with that email already exists.');
        } else {
            q('INSERT INTO staff (name, email, password_hash, role, office, active, created_at) VALUES (?,?,?,?,?,1,?)',
                [$name, $email, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $role, $office, now()]);
            $sid = (int)db()->lastInsertId();
            $token = create_token('staff', $sid, 'reset', 60 * 24 * 3);
            send_mail($email, 'Your Nextway staff portal account',
                "Hello $name,\n\n{$admin['name']} has created a staff account for you on the Nextway student portal.\n\nChoose your password here (the link works for 3 days):\n"
                . abs_url('/portal/reset.php?token=' . $token) . "\n\nThen sign in at " . abs_url('/portal/staff/login.php'));
            audit('staff', (int)$admin['id'], 'staff_add', null, $email);
            flash('success', "Account created. $name has been emailed a link to choose a password.");
        }
    } elseif ($action === 'toggle' || $action === 'reset') {
        $u = q_one('SELECT * FROM staff WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        if (!$u) {
            flash('error', 'Staff account not found.');
        } elseif ($action === 'toggle') {
            if ((int)$u['id'] === (int)$admin['id']) {
                flash('error', 'You cannot disable your own account.');
            } else {
                q('UPDATE staff SET active = ? WHERE id = ?', [(int)$u['active'] ? 0 : 1, $u['id']]);
                audit('staff', (int)$admin['id'], (int)$u['active'] ? 'staff_disable' : 'staff_enable', null, $u['email']);
                flash('success', $u['name'] . ((int)$u['active'] ? ' can no longer sign in.' : ' can sign in again.'));
            }
        } else {
            $token = create_token('staff', (int)$u['id'], 'reset', 60 * 24);
            send_mail($u['email'], 'Reset your Nextway staff portal password',
                "Hello {$u['name']},\n\nChoose a new password here (the link works for 24 hours):\n" . abs_url('/portal/reset.php?token=' . $token));
            audit('staff', (int)$admin['id'], 'staff_reset', null, $u['email']);
            flash('success', 'A password reset link has been emailed to ' . $u['email'] . '.');
        }
    }
    redirect('/portal/staff/users.php');
}

$users = q_all('SELECT * FROM staff ORDER BY active DESC, name');
page_header('Staff accounts', 'staff', $admin);
?>
<div class="p-head"><div><span class="kicker">Admin</span><h1>Staff accounts</h1></div></div>
<div class="p-table-wrap">
<table class="p-table">
<thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Office</th><th scope="col">Last sign-in</th><th scope="col"></th></tr></thead>
<tbody>
<?php foreach ($users as $u): ?>
<tr class="<?= (int)$u['active'] ? '' : 'removed' ?>">
<td><?= e($u['name']) ?><?= (int)$u['active'] ? '' : ' <small>(disabled)</small>' ?></td>
<td><?= e($u['email']) ?></td>
<td><?= e(ucfirst($u['role'])) ?></td>
<td><?= e($u['office']) ?></td>
<td><?= e(fmt_date($u['last_login_at'], true)) ?></td>
<td class="p-nowrap">
<form method="post" class="p-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="p-link-btn" name="action" value="reset" type="submit">Send reset link</button></form>
<?php if ((int)$u['id'] !== (int)$admin['id']): ?> · <form method="post" class="p-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="p-link-btn" name="action" value="toggle" type="submit"><?= (int)$u['active'] ? 'Disable' : 'Enable' ?></button></form><?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<form class="p-card p-narrow" method="post">
<h2>Add a staff member</h2>
<?= csrf_field() ?>
<input type="hidden" name="action" value="add">
<div class="field"><label for="n-name">Name</label><input id="n-name" name="name" required maxlength="100"></div>
<div class="field"><label for="n-email">Email</label><input id="n-email" name="email" type="email" required maxlength="190"></div>
<div class="two">
<div class="field"><label for="n-role">Role</label><select id="n-role" name="role"><option value="counsellor">Counsellor</option><option value="admin">Admin</option></select></div>
<div class="field"><label for="n-office">Office</label><select id="n-office" name="office"><option value="">Any</option><?php foreach (OFFICES as $o): ?><option><?= e($o) ?></option><?php endforeach; ?></select></div>
</div>
<button class="btn btn-blue" type="submit">Create account and email a password link</button>
</form>
<?php page_footer();
