<?php
/** Admin: who did what, newest first. */
require dirname(__DIR__) . '/lib/bootstrap.php';
$admin = require_staff('admin');

$who = get_str('who', 10);
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 100;
$where = '1=1';
$params = [];
if ($who === 'staff' || $who === 'student') { $where = 'l.actor_type = ?'; $params[] = $who; }
$rows = q_all("SELECT l.*, st.name AS staff_name, sd.name AS student_name, a.ref
    FROM audit_log l
    LEFT JOIN staff st ON l.actor_type = 'staff' AND st.id = l.actor_id
    LEFT JOIN students sd ON l.actor_type = 'student' AND sd.id = l.actor_id
    LEFT JOIN applications a ON a.id = l.application_id
    WHERE $where ORDER BY l.id DESC LIMIT " . ($per + 1) . ' OFFSET ' . (($page - 1) * $per), $params);
$more = count($rows) > $per;
$rows = array_slice($rows, 0, $per);

page_header('Activity log', 'staff', $admin);
?>
<div class="p-head"><div><span class="kicker">Admin</span><h1>Activity log</h1><p class="muted">Every sign-in, upload, view, download and change in the portal.</p></div></div>
<div class="p-chips">
<a class="p-chip<?= $who === '' ? ' on' : '' ?>" href="?">Everyone</a>
<a class="p-chip<?= $who === 'staff' ? ' on' : '' ?>" href="?who=staff">Staff</a>
<a class="p-chip<?= $who === 'student' ? ' on' : '' ?>" href="?who=student">Students</a>
</div>
<div class="p-table-wrap">
<table class="p-table">
<thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">What</th><th scope="col">Application</th><th scope="col">IP address</th></tr></thead>
<tbody>
<?php foreach ($rows as $l): ?>
<tr>
<td class="p-nowrap"><?= e(fmt_date($l['created_at'], true)) ?></td>
<td><?= e($l['actor_type'] === 'staff' ? ($l['staff_name'] ?? 'Former staff') : ($l['student_name'] ?? 'Student')) ?> <small class="muted"><?= e($l['actor_type']) ?></small></td>
<td><?= e(activity_label($l['action'])) ?><?= in_array($l['action'], ['staff_add', 'staff_disable', 'staff_enable', 'staff_reset', 'export_csv', 'purge_files', 'download_zip'], true) ? ' <small class="muted">' . e($l['detail']) . '</small>' : '' ?></td>
<td><?php if ($l['application_id']): ?><a href="/portal/staff/application.php?id=<?= (int)$l['application_id'] ?>"><?= e($l['ref'] ?: 'Draft #' . $l['application_id']) ?></a><?php endif; ?></td>
<td><small class="muted"><?= e($l['ip']) ?></small></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="muted">Nothing yet.</td></tr><?php endif; ?>
</tbody>
</table>
</div>
<p><?php if ($page > 1): ?><a href="?<?= e(http_build_query(array_filter(['who' => $who, 'page' => $page - 1]))) ?>">&larr; Newer</a><?php endif; ?>
<?php if ($more): ?> <a href="?<?= e(http_build_query(array_filter(['who' => $who, 'page' => $page + 1]))) ?>">Older &rarr;</a><?php endif; ?></p>
<?php page_footer();
