<?php
require dirname(__DIR__) . '/lib/bootstrap.php';
$staff = require_staff();

$f = [
    'q' => get_str('q', 100),
    'stage' => get_str('stage', 30),
    'office' => get_str('office', 40),
    'country' => get_str('country', 60),
    'intake' => get_str('intake', 7),
    'counsellor' => get_str('counsellor', 10),
];
$where = ['1=1'];
$params = [];
if ($f['stage'] === '') {
    $where[] = "a.stage <> 'draft'"; // drafts are hidden unless asked for
} elseif (isset(STAGES[$f['stage']])) {
    $where[] = 'a.stage = ?'; $params[] = $f['stage'];
}
if (in_array($f['office'], OFFICES, true)) { $where[] = 'a.office = ?'; $params[] = $f['office']; }
if (in_array($f['country'], DESTINATIONS, true)) { $where[] = 'a.countries LIKE ?'; $params[] = '%' . $f['country'] . '%'; }
if ($f['counsellor'] === 'me') { $where[] = 'a.counsellor_id = ?'; $params[] = $staff['id']; }
elseif ($f['counsellor'] === 'none') { $where[] = 'a.counsellor_id IS NULL'; }
elseif (ctype_digit($f['counsellor'])) { $where[] = 'a.counsellor_id = ?'; $params[] = (int)$f['counsellor']; }
if (preg_match('/^\d{4}-\d{2}$/', $f['intake'])) { $where[] = 'a.intake = ?'; $params[] = $f['intake']; }
if ($f['q'] !== '') {
    // '!' escapes LIKE wildcards; a backslash would need different quoting in MySQL and SQLite
    $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $f['q']) . '%';
    $where[] = "(s.name LIKE ? ESCAPE '!' OR s.email LIKE ? ESCAPE '!' OR s.phone LIKE ? ESCAPE '!' OR a.ref LIKE ? ESCAPE '!')";
    array_push($params, $like, $like, $like, $like);
}
$export = get_str('export', 5) === 'csv';
$rows = q_all("SELECT a.*, s.name AS student_name, s.phone AS student_phone, s.email AS student_email, c.name AS counsellor_name,
        (SELECT COUNT(*) FROM documents d WHERE d.application_id = a.id AND d.removed_at IS NULL) AS doc_count,
        (SELECT COUNT(*) FROM documents d WHERE d.application_id = a.id AND d.removed_at IS NULL AND d.status = 'uploaded') AS to_review,
        (SELECT COUNT(*) FROM messages m WHERE m.application_id = a.id AND m.sender_type = 'student' AND m.read_at IS NULL) AS unread
    FROM applications a JOIN students s ON s.id = a.student_id LEFT JOIN staff c ON c.id = a.counsellor_id
    WHERE " . implode(' AND ', $where) . '
    ORDER BY a.updated_at DESC' . ($export ? '' : ' LIMIT 500'), $params);

if ($export) {
    audit('staff', (int)$staff['id'], 'export_csv', null, count($rows) . ' rows');
    header_remove('Cache-Control');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="nextway-applications-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: private, no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // so Excel reads Bangla and other non-English letters correctly
    // A leading = + - @ would make Excel run the cell as a formula
    $cell = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
    fputcsv($out, ['Ref', 'Student', 'Phone', 'Email', 'Level', 'Countries', 'Intake', 'Office', 'Stage', 'Counsellor', 'Files', 'Submitted', 'Updated'], ',', '"', '');
    foreach ($rows as $r) {
        fputcsv($out, array_map($cell, [$r['ref'] ?: 'Draft #' . $r['id'], $r['student_name'], $r['student_phone'], $r['student_email'], $r['level'],
            $r['countries'], $r['intake'], $r['office'], stage_label($r['stage']), $r['counsellor_name'] ?? '', $r['doc_count'],
            $r['submitted_at'] ?? '', $r['updated_at']]), ',', '"', '');
    }
    exit;
}
$counsellors = q_all('SELECT id, name FROM staff WHERE active = 1 ORDER BY name');

$counts = [];
foreach (q_all('SELECT stage, COUNT(*) AS n FROM applications GROUP BY stage') as $r) $counts[$r['stage']] = (int)$r['n'];
$intakes = array_column(q_all("SELECT DISTINCT intake FROM applications WHERE intake <> '' ORDER BY intake"), 'intake');

page_header('Applications', 'staff', $staff);
?>
<div class="p-head"><div><span class="kicker">Staff area</span><h1>Applications</h1></div></div>

<div class="p-chips" aria-label="Count by stage">
<?php foreach (STAGES as $k => [$label]): if (empty($counts[$k])) continue; ?>
<a class="p-chip<?= $f['stage'] === $k ? ' on' : '' ?>" href="?stage=<?= e($k) ?>"><?= e($label) ?> <b><?= $counts[$k] ?></b></a>
<?php endforeach; ?>
</div>

<form class="p-filters" method="get">
<div class="field"><label for="q">Search</label><input id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Name, phone, email or NW-…"></div>
<div class="field"><label for="st">Stage</label><select id="st" name="stage"><option value="">All submitted</option><?php foreach (STAGES as $k => [$label]): ?><option value="<?= e($k) ?>"<?= $f['stage'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="field"><label for="of">Office</label><select id="of" name="office"><option value="">All</option><?php foreach (OFFICES as $o): ?><option<?= $f['office'] === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></div>
<div class="field"><label for="co">Country</label><select id="co" name="country"><option value="">All</option><?php foreach (DESTINATIONS as $o): ?><option<?= $f['country'] === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></div>
<div class="field"><label for="cn">Counsellor</label><select id="cn" name="counsellor"><option value="">Anyone</option><option value="me"<?= $f['counsellor'] === 'me' ? ' selected' : '' ?>>Me</option><option value="none"<?= $f['counsellor'] === 'none' ? ' selected' : '' ?>>Not assigned</option><?php foreach ($counsellors as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $f['counsellor'] === (string)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
<div class="field"><label for="in">Intake</label><select id="in" name="intake"><option value="">All</option><?php foreach ($intakes as $o): ?><option<?= $f['intake'] === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></div>
<div class="p-filter-btns"><button class="btn btn-blue btn-sm" type="submit">Filter</button><a class="btn btn-outline btn-sm" href="/portal/staff/">Clear</a></div>
</form>

<div class="p-list-bar"><p class="muted"><?= count($rows) ?> application<?= count($rows) === 1 ? '' : 's' ?><?= count($rows) === 500 ? ' (showing the 500 most recent; narrow the filters)' : '' ?></p>
<a class="btn btn-outline btn-sm" href="?<?= e(http_build_query(array_filter($f) + ['export' => 'csv'])) ?>">Export to Excel (CSV)</a></div>
<div class="p-table-wrap">
<table class="p-table p-list">
<thead><tr><th scope="col">Ref</th><th scope="col">Student</th><th scope="col">Level</th><th scope="col">Countries</th><th scope="col">Intake</th><th scope="col">Office</th><th scope="col">Counsellor</th><th scope="col">Files</th><th scope="col">Stage</th><th scope="col">Updated</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><a href="/portal/staff/application.php?id=<?= (int)$r['id'] ?>"><?= e($r['ref'] ?: 'Draft #' . $r['id']) ?></a></td>
<td><a href="/portal/staff/application.php?id=<?= (int)$r['id'] ?>"><b><?= e($r['student_name']) ?></b></a><br><small class="muted"><?= e($r['student_phone']) ?></small></td>
<td><?= e($r['level']) ?></td>
<td><?= e($r['countries']) ?></td>
<td><?= e($r['intake']) ?></td>
<td><?= e($r['office']) ?></td>
<td><?= $r['counsellor_name'] !== null ? e($r['counsellor_name']) : '<span class="muted">–</span>' ?></td>
<td><?= (int)$r['doc_count'] ?><?php if ((int)$r['to_review']): ?> <span class="p-pill" title="Files waiting for review"><?= (int)$r['to_review'] ?> new</span><?php endif; ?><?php if ((int)$r['unread']): ?> <span class="p-pill msg" title="Unread messages from the student">✉ <?= (int)$r['unread'] ?></span><?php endif; ?></td>
<td><?= stage_badge($r['stage']) ?></td>
<td><small><?= e(fmt_date($r['updated_at'])) ?></small></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="10" class="muted">No applications match these filters.</td></tr><?php endif; ?>
</tbody>
</table>
</div>
<?php page_footer();
