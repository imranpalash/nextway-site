<?php
/** Admin: delete the files of applications closed longer ago than the retention period. */
require dirname(__DIR__) . '/lib/bootstrap.php';
$admin = require_staff('admin');
$months = (int)portal_config()['retention_months'];

if (is_post()) {
    require_csrf();
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $due = array_column(retention_due(), null, 'id');
    $apps = 0; $files = 0;
    foreach ($ids as $id) {
        if (!isset($due[$id])) continue; // only applications that are really due
        $files += purge_files($due[$id], 'staff', (int)$admin['id']);
        $apps++;
    }
    flash('success', "Deleted $files file" . ($files === 1 ? '' : 's') . " from $apps application" . ($apps === 1 ? '' : 's') . '.');
    redirect('/portal/staff/retention.php');
}

$due = retention_due();
page_header('Retention', 'staff', $admin);
?>
<div class="p-head"><div><span class="kicker">Admin</span><h1>Delete old documents</h1>
<p class="muted">The privacy policy says documents are deleted within 12 months after an application is closed. These applications were closed more than <?= $months ?> months ago. Deleting removes the uploaded files for good; the form answers, notes and history are kept.</p></div></div>
<?php if (!$due): ?>
<div class="p-card"><p>Nothing is due. Applications appear here <?= $months ?> months after they are set to <b>Closed</b>.</p></div>
<?php else: ?>
<form method="post" class="p-card">
<?= csrf_field() ?>
<div class="p-table-wrap"><table class="p-table">
<thead><tr><th scope="col"><input type="checkbox" checked data-check-all aria-label="Select all"></th><th scope="col">Application</th><th scope="col">Student</th><th scope="col">Closed</th><th scope="col">Files</th></tr></thead>
<tbody>
<?php foreach ($due as $a): ?>
<tr><td><input type="checkbox" name="ids[]" value="<?= (int)$a['id'] ?>" checked aria-label="Select <?= e($a['ref']) ?>"></td>
<td><a href="/portal/staff/application.php?id=<?= (int)$a['id'] ?>"><?= e($a['ref'] ?: 'Draft #' . $a['id']) ?></a></td>
<td><?= e($a['student_name']) ?></td><td><?= e(fmt_date($a['closed_at'])) ?></td><td><?= (int)$a['doc_count'] ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<button class="btn btn-blue" type="submit" data-confirm="Delete these files permanently?">Delete files of selected applications</button>
</form>
<?php endif; ?>
<p class="muted">To run this automatically, add a monthly cron job in cPanel: <code>php <?= e(PORTAL_ROOT) ?>/cron/retention.php</code></p>
<?php page_footer();
