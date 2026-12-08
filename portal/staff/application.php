<?php
require dirname(__DIR__) . '/lib/bootstrap.php';
$staff = require_staff();

$id = (int)($_GET['id'] ?? 0);
$app = q_one('SELECT * FROM applications WHERE id = ?', [$id]);
if (!$app) { http_response_code(404); exit('Application not found.'); }
$student = q_one('SELECT * FROM students WHERE id = ?', [$app['student_id']]);

if (is_post()) {
    require_csrf();
    $action = post_str('action', 20);
    if ($action === 'stage') {
        $stage = post_str('stage', 30);
        $msg = mb_substr(trim((string)($_POST['message'] ?? '')), 0, 2000);
        if (!isset(STAGES[$stage]) || $stage === 'draft') {
            flash('error', 'Please choose a stage.');
        } elseif ($stage === 'docs_needed' && $msg === '') {
            flash('error', 'Please write what the student needs to send or change.');
        } else {
            change_stage($app, $stage, $msg, $staff);
            flash('success', 'Stage changed to ' . stage_label($stage) . ' and the student has been emailed.');
        }
    } elseif ($action === 'note') {
        $body = mb_substr(trim((string)($_POST['body'] ?? '')), 0, 4000);
        if ($body !== '') {
            q('INSERT INTO notes (application_id, staff_id, body, created_at) VALUES (?,?,?,?)', [$app['id'], $staff['id'], $body, now()]);
            audit('staff', (int)$staff['id'], 'note', (int)$app['id']);
            flash('success', 'Note added.');
        }
    }
    redirect('/portal/staff/application.php?id=' . $app['id']);
}

audit('staff', (int)$staff['id'], 'view_app', (int)$app['id']);
$data = app_data($app);
$docs = q_all('SELECT * FROM documents WHERE application_id = ? ORDER BY removed_at IS NOT NULL, uploaded_at', [$app['id']]);
$notes = q_all('SELECT n.*, st.name AS staff_name FROM notes n LEFT JOIN staff st ON st.id = n.staff_id WHERE n.application_id = ? ORDER BY n.id DESC', [$app['id']]);
$history = q_all('SELECT h.*, st.name AS staff_name FROM stage_history h LEFT JOIN staff st ON st.id = h.staff_id WHERE h.application_id = ? ORDER BY h.id DESC', [$app['id']]);
$missing = missing_fields($data);
$missingDocs = missing_documents($app);

page_header(($app['ref'] ?: 'Draft') . ' – ' . $student['name'], 'staff', $staff);
?>
<p><a href="/portal/staff/">&larr; All applications</a></p>
<div class="p-head">
<div><span class="kicker"><?= e($app['ref'] ?: 'Draft #' . $app['id']) ?></span><h1><?= e($student['name']) ?></h1>
<p class="muted"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $student['phone'])) ?>"><?= e($student['phone']) ?></a> · <a href="mailto:<?= e($student['email']) ?>"><?= e($student['email']) ?></a><?= $student['email_verified_at'] ? '' : ' (email not confirmed)' ?> · Signed up <?= e(fmt_date($student['created_at'])) ?><?= $app['submitted_at'] ? ' · Submitted ' . e(fmt_date($app['submitted_at'])) : '' ?></p></div>
<?= stage_badge($app['stage']) ?>
</div>

<div class="p-staff-grid">
<div>
<section class="p-card">
<h2>Documents</h2>
<?php if ($missingDocs): ?><p class="p-warn">Required and missing: <?= e(implode(', ', $missingDocs)) ?></p><?php endif; ?>
<?php if (!$docs): ?><p class="muted">No files uploaded yet.</p><?php else: ?>
<div class="p-table-wrap"><table class="p-table">
<thead><tr><th scope="col">Type</th><th scope="col">File</th><th scope="col">Size</th><th scope="col">Uploaded</th><th scope="col"></th></tr></thead>
<tbody>
<?php foreach ($docs as $d): ?>
<tr class="<?= $d['removed_at'] ? 'removed' : '' ?>">
<td><?= e($d['label'] ?: (DOC_TYPES[$d['doc_type']][0] ?? $d['doc_type'])) ?></td>
<td><?= e($d['original_name']) ?><?= $d['removed_at'] ? ' <small>(removed by student ' . e(fmt_date($d['removed_at'])) . ')</small>' : '' ?></td>
<td><?= e(fmt_bytes((int)$d['size_bytes'])) ?></td>
<td><?= e(fmt_date($d['uploaded_at'])) ?></td>
<td class="p-nowrap"><a href="/portal/file.php?id=<?= (int)$d['id'] ?>&amp;view=1" target="_blank" rel="noopener">View</a> · <a href="/portal/file.php?id=<?= (int)$d['id'] ?>">Download</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</section>

<section class="p-card">
<h2>Application form</h2>
<?php if ($missing): ?><p class="p-warn">Incomplete sections: <?= e(implode(', ', array_map(fn($k) => form_steps()[$k]['title'], array_keys($missing)))) ?></p><?php endif; ?>
<?= render_answers($data) ?>
<p><button class="btn btn-outline btn-sm" type="button" data-print>Print</button></p>
</section>
</div>

<aside>
<section class="p-card">
<h2>Change stage</h2>
<form method="post">
<?= csrf_field() ?>
<input type="hidden" name="action" value="stage">
<div class="field"><label for="stage">New stage</label><select id="stage" name="stage" required>
<?php foreach (STAGES as $k => [$label]): if ($k === 'draft') continue; ?><option value="<?= e($k) ?>"<?= $app['stage'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
</select></div>
<div class="field"><label for="msg">Message to the student <small class="hint">(emailed; required for Documents needed)</small></label><textarea id="msg" name="message" rows="4" maxlength="2000"></textarea></div>
<button class="btn btn-blue p-wide" type="submit">Update and email student</button>
<p class="hint">Choosing <b>Documents needed</b> unlocks the form so the student can make changes and resubmit.</p>
</form>
</section>

<section class="p-card">
<h2>Internal notes</h2>
<p class="hint">Only staff can see these.</p>
<form method="post">
<?= csrf_field() ?>
<input type="hidden" name="action" value="note">
<div class="field"><label for="note" class="sr-only">New note</label><textarea id="note" name="body" rows="3" maxlength="4000" placeholder="Add a note…" required></textarea></div>
<button class="btn btn-outline btn-sm" type="submit">Add note</button>
</form>
<ul class="p-notes">
<?php foreach ($notes as $n): ?><li><p><?= nl2br(e($n['body'])) ?></p><small class="muted"><?= e($n['staff_name'] ?? 'Former staff') ?> · <?= e(fmt_date($n['created_at'], true)) ?></small></li><?php endforeach; ?>
</ul>
</section>

<section class="p-card">
<h2>History</h2>
<ol class="p-timeline">
<?php foreach ($history as $h): ?><li><?= stage_badge($h['stage']) ?> <time><?= e(fmt_date($h['created_at'], true)) ?></time><br><small class="muted"><?= e($h['staff_name'] ?? 'Student') ?></small><?php if ($h['message'] !== ''): ?><p><?= nl2br(e($h['message'])) ?></p><?php endif; ?></li><?php endforeach; ?>
<?php if (!$history): ?><li class="muted">Not submitted yet.</li><?php endif; ?>
</ol>
</section>
</aside>
</div>
<?php page_footer();
