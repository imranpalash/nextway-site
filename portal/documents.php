<?php
require __DIR__ . '/lib/bootstrap.php';
$student = require_student();
$app = student_application($student);
$c = portal_config();

if (is_post()) {
    require_csrf();
    $action = post_str('action', 20);
    if ($action === 'upload') {
        $type = post_str('doc_type', 40);
        if (!student_can_upload($app)) {
            flash('error', 'Uploads are closed for this application. Please contact your counsellor.');
        } elseif (!isset(DOC_TYPES[$type])) {
            flash('error', 'Please choose what kind of document this is.');
        } else {
            $label = $type === 'other' ? post_str('label', 100) : DOC_TYPES[$type][0];
            if ($type === 'other' && $label === '') $label = 'Other document';
            $res = store_upload($app, $_FILES['file'] ?? [], $type, $label);
            if (is_int($res)) {
                audit('student', (int)$student['id'], 'upload', (int)$app['id'], $type);
                q('UPDATE applications SET updated_at = ? WHERE id = ?', [now(), $app['id']]);
                flash('success', 'Uploaded: ' . $label . '.');
            } else {
                flash('error', $res);
            }
        }
    } elseif ($action === 'remove') {
        $doc = q_one('SELECT * FROM documents WHERE id = ? AND application_id = ? AND removed_at IS NULL', [(int)($_POST['doc_id'] ?? 0), $app['id']]);
        // Any file the counsellor asked to replace can go; otherwise only while the form is open, and never an approved one.
        $canRemove = $doc && $doc['status'] !== 'approved' && ($doc['status'] === 'reupload' ? student_can_upload($app) : student_can_edit($app));
        if ($canRemove) {
            // Kept on disk for the counsellor; hidden from the student's list.
            q('UPDATE documents SET removed_at = ? WHERE id = ?', [now(), $doc['id']]);
            audit('student', (int)$student['id'], 'remove_doc', (int)$app['id'], (string)$doc['id']);
            flash('success', 'Removed ' . $doc['original_name'] . '.');
        } else {
            flash('error', 'That file cannot be removed now. Please contact your counsellor.');
        }
    }
    redirect('/portal/documents.php');
}

$docs = q_all('SELECT * FROM documents WHERE application_id = ? AND removed_at IS NULL ORDER BY uploaded_at', [$app['id']]);
$byType = [];
foreach ($docs as $d) $byType[$d['doc_type']][] = $d;
$used = student_usage_bytes((int)$app['id']);
$flagged = array_filter($docs, fn($d) => $d['status'] === 'reupload');

page_header('Documents', 'student', $student);
?>
<div class="p-head"><div><span class="kicker">Documents</span><h1>Upload your documents</h1></div><?= stage_badge($app['stage']) ?></div>
<p class="muted">PDF, JPG or PNG, up to <?= (int)$c['max_file_mb'] ?> MB each. Scan or photograph each page clearly. Your files are stored privately and only Nextway counsellors can see them.</p>

<?php if ($flagged): ?>
<div class="p-flash error" role="alert"><b>Your counsellor needs <?= count($flagged) === 1 ? 'one file' : count($flagged) . ' files' ?> again.</b> Upload a new copy, then remove the old one.<ul>
<?php foreach ($flagged as $d): ?><li><?= e($d['label']) ?> (<?= e($d['original_name']) ?>): <?= e($d['review_note']) ?></li><?php endforeach; ?>
</ul></div>
<?php endif; ?>

<?php if (student_can_upload($app)): ?>
<form class="p-card p-upload" method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<input type="hidden" name="action" value="upload">
<input type="hidden" name="MAX_FILE_SIZE" value="<?= (int)$c['max_file_mb'] * 1048576 ?>">
<div class="p-upload-row">
<div class="field"><label for="u-type">Document</label><select id="u-type" name="doc_type" required><option value="">Choose…</option><?php foreach (DOC_TYPES as $k => [$label, $req]): ?><option value="<?= e($k) ?>"><?= e($label) ?><?= $req ? ' (required)' : '' ?></option><?php endforeach; ?></select></div>
<div class="field p-other-label" hidden><label for="u-label">What is it?</label><input id="u-label" name="label" maxlength="100" placeholder="e.g. Experience letter"></div>
<div class="field"><label for="u-file">File</label><input id="u-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required></div>
<button class="btn btn-blue" type="submit">Upload</button>
</div>
<p class="hint">Used <?= e(fmt_bytes($used)) ?> of <?= (int)$c['max_student_mb'] ?> MB. You can upload several files for the same document, for example one per page.</p>
</form>
<?php endif; ?>

<div class="p-table-wrap">
<table class="p-table p-docs">
<thead><tr><th scope="col">Document</th><th scope="col">Files</th></tr></thead>
<tbody>
<?php foreach (DOC_TYPES as $k => [$label, $req]): $files = $byType[$k] ?? []; if (!$files && $k === 'other') continue; ?>
<?php $ok = (bool)array_filter($files, fn($d) => $d['status'] !== 'reupload'); ?>
<tr class="<?= $ok ? 'has' : ($req ? 'need' : '') ?>">
<th scope="row"><?= e($label) ?><?= $req ? ' <span class="req">*</span>' : '' ?></th>
<td>
<?php if (!$files): ?><span class="muted"><?= $req ? 'Required, not uploaded yet' : 'Optional' ?></span><?php endif; ?>
<?php foreach ($files as $d): ?>
<div class="p-file">
<a href="/portal/file.php?id=<?= (int)$d['id'] ?>&amp;view=1" target="_blank" rel="noopener"><?= e($d['original_name']) ?></a>
<?php if ($k === 'other'): ?><small>(<?= e($d['label']) ?>)</small><?php endif; ?>
<small class="muted"><?= e(fmt_bytes((int)$d['size_bytes'])) ?> · <?= e(fmt_date($d['uploaded_at'])) ?></small>
<?= doc_status_badge($d) ?>
<?php if ($d['status'] !== 'approved' && ($d['status'] === 'reupload' ? student_can_upload($app) : student_can_edit($app))): ?>
<form method="post" class="p-inline"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="doc_id" value="<?= (int)$d['id'] ?>"><button type="submit" class="p-link-btn" data-confirm="Remove this file?">Remove</button></form>
<?php endif; ?>
</div>
<?php endforeach; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<p><a class="link-arrow" href="/portal/">Back to dashboard</a></p>
<?php page_footer();
