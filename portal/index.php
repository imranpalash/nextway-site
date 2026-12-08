<?php
require __DIR__ . '/lib/bootstrap.php';
$student = require_student();
$app = student_application($student);
$data = app_data($app);
$steps = form_steps();
$missing = missing_fields($data);
$missingDocs = missing_documents($app);
$docCount = (int)q_val('SELECT COUNT(*) FROM documents WHERE application_id = ? AND removed_at IS NULL', [$app['id']]);
$history = q_all('SELECT stage, message, created_at FROM stage_history WHERE application_id = ? ORDER BY id DESC', [$app['id']]);
$done = count($steps) - count($missing);
$flagged = (int)q_val("SELECT COUNT(*) FROM documents WHERE application_id = ? AND removed_at IS NULL AND status = 'reupload'", [$app['id']]);
$messages = app_messages((int)$app['id']);
$unread = count(array_filter($messages, fn($m) => $m['sender_type'] === 'staff' && !$m['read_at']));
mark_read((int)$app['id'], 'staff');

page_header('Dashboard', 'student', $student);
?>
<div class="p-head">
<div>
<span class="kicker">Your application<?= $app['ref'] ? ' · ' . e($app['ref']) : '' ?></span>
<h1>Hello, <?= e(strtok($student['name'], ' ')) ?>.</h1>
</div>
<?= stage_badge($app['stage']) ?>
</div>

<div class="p-status">
<p><?= e(STAGES[$app['stage']][1] ?? '') ?></p>
<?php if ($app['stage'] === 'docs_needed' && $history && $history[0]['message'] !== ''): ?>
<div class="p-flash info"><b>Message from your counsellor:</b><br><?= nl2br(e($history[0]['message'])) ?></div>
<?php endif; ?>
<?php if ($flagged): ?><div class="p-flash error"><a href="/portal/documents.php"><?= $flagged === 1 ? 'One document needs' : $flagged . ' documents need' ?> uploading again.</a></div><?php endif; ?>
<?php if ($unread): ?><div class="p-flash info"><a href="#messages">You have <?= $unread === 1 ? 'a new message' : $unread . ' new messages' ?> from your counsellor.</a></div><?php endif; ?>
</div>

<div class="p-grid2">
<a class="p-tile" href="/portal/application.php">
<span class="p-tile-k">Step 1</span>
<h2>Application form</h2>
<p><?= $done ?> of <?= count($steps) ?> sections complete</p>
<span class="p-bar"><i style="width:<?= (int)round($done / count($steps) * 100) ?>%"></i></span>
<span class="link-arrow"><?= student_can_edit($app) ? ($done ? 'Continue' : 'Start') . ' the form' : 'View your answers' ?></span>
</a>
<a class="p-tile" href="/portal/documents.php">
<span class="p-tile-k">Step 2</span>
<h2>Documents</h2>
<p><?= $docCount ?> file<?= $docCount === 1 ? '' : 's' ?> uploaded<?= $missingDocs ? ' · ' . count($missingDocs) . ' required still missing' : ' · all required documents in' ?></p>
<span class="p-bar"><i style="width:<?= (int)round((1 - count($missingDocs) / max(1, count(array_filter(DOC_TYPES, fn($d) => $d[1])))) * 100) ?>%"></i></span>
<span class="link-arrow">Upload documents</span>
</a>
</div>

<?php if (student_can_edit($app)): ?>
<div class="p-card p-submit-card">
<h2>Step 3: Submit</h2>
<?php if ($missing || $missingDocs): ?>
<p>When the form is complete and the required documents are uploaded, you can submit your application from the last step of the form.</p>
<?php else: ?>
<p>Everything required is in. Check your answers and submit.</p>
<a class="btn btn-amber" href="/portal/application.php?step=declaration">Review and submit</a>
<?php endif; ?>
</div>
<?php endif; ?>

<h2 class="p-h2" id="messages">Messages</h2>
<div class="p-card">
<p class="muted">Questions about your application? Write to your counsellor here. You will also get their reply by email.</p>
<?= render_messages($messages, 'student') ?>
<form method="post" action="/portal/messages.php" class="p-msg-form">
<?= csrf_field() ?>
<div class="field"><label for="m-body" class="sr-only">Your message</label><textarea id="m-body" name="body" rows="3" maxlength="3000" required placeholder="Write a message…"></textarea></div>
<button class="btn btn-blue btn-sm" type="submit">Send message</button>
</form>
</div>

<?php if ($history): ?>
<h2 class="p-h2">Progress</h2>
<ol class="p-timeline">
<?php foreach ($history as $h): ?>
<li><?= stage_badge($h['stage']) ?> <time><?= e(fmt_date($h['created_at'], true)) ?></time><?php if ($h['message'] !== ''): ?><p><?= nl2br(e($h['message'])) ?></p><?php endif; ?></li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
<?php page_footer();
