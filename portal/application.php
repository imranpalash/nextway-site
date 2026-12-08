<?php
require __DIR__ . '/lib/bootstrap.php';
$student = require_student();
$app = student_application($student);
$data = app_data($app);
$steps = form_steps();
$keys = array_keys($steps);
$editable = student_can_edit($app);

$key = get_str('step', 30);
if (!isset($steps[$key])) $key = $keys[0];
$i = array_search($key, $keys, true);
$step = $steps[$key];
$errors = [];

if (is_post()) {
    require_csrf();
    if (!$editable) {
        flash('error', 'Your application has been submitted, so the form is locked. Contact your counsellor if something needs to change.');
        redirect('/portal/application.php?step=' . $key);
    }
    $data[$key] = clean_step($step, $_POST);
    if ($key === 'plan' && is_array($_POST['countries'] ?? null) && count($_POST['countries']) > 3) {
        flash('info', 'Only your first 3 countries were saved.');
    }
    save_app_data($app, $data);
    $app = q_one('SELECT * FROM applications WHERE id = ?', [$app['id']]);
    $action = post_str('action', 20);

    if ($action === 'submit') {
        $missing = missing_fields($data);
        $missingDocs = missing_documents($app);
        if (!$missing && !$missingDocs) {
            submit_application($app, $student);
            flash('success', 'Your application has been submitted. We have emailed you a confirmation.');
            redirect('/portal/');
        }
        $errors = ['missing' => $missing, 'docs' => $missingDocs];
    } elseif ($action === 'back' && $i > 0) {
        redirect('/portal/application.php?step=' . $keys[$i - 1]);
    } elseif ($action === 'next' && $i < count($keys) - 1) {
        redirect('/portal/application.php?step=' . $keys[$i + 1]);
    } else {
        flash('success', 'Saved.');
        redirect('/portal/application.php?step=' . $key);
    }
}

$missingAll = missing_fields($data);
page_header($step['title'] . ' – Application form', 'student', $student);
?>
<div class="p-head"><div><span class="kicker">Application form · step <?= $i + 1 ?> of <?= count($keys) ?></span><h1><?= e($step['title']) ?></h1></div><?= stage_badge($app['stage']) ?></div>

<div class="p-form-layout">
<nav class="p-steps" aria-label="Form steps">
<ol>
<?php foreach ($steps as $k => $s): ?>
<li class="<?= $k === $key ? 'on' : '' ?> <?= empty($missingAll[$k]) ? 'ok' : '' ?>"><a href="/portal/application.php?step=<?= e($k) ?>"<?= $k === $key ? ' aria-current="step"' : '' ?>><?= e($s['title']) ?></a></li>
<?php endforeach; ?>
</ol>
</nav>

<div class="p-card">
<?php if (!$editable): ?><div class="p-flash info">Your application has been submitted, so these answers are locked. Contact your counsellor if something needs to change.</div><?php endif; ?>
<?php if ($errors): ?>
<div class="p-flash error" role="alert"><b>Almost there. Please finish these before submitting:</b><ul>
<?php foreach ($errors['missing'] as $sk => $labels): ?><li><a href="/portal/application.php?step=<?= e($sk) ?>"><?= e($steps[$sk]['title']) ?></a>: <?= e(implode(', ', $labels)) ?></li><?php endforeach; ?>
<?php if ($errors['docs']): ?><li><a href="/portal/documents.php">Documents</a>: <?= e(implode(', ', $errors['docs'])) ?></li><?php endif; ?>
</ul></div>
<?php endif; ?>
<?php if (!empty($step['intro'])): ?><p class="muted"><?= e($step['intro']) ?></p><?php endif; ?>
<form method="post" class="p-form" novalidate>
<?= csrf_field() ?>
<?php if ($key === 'declaration'): ?>
<p>Please check your answers below. Fields marked <span class="req">*</span> in the form are needed before you can submit.</p>
<details class="p-review"><summary>Show all my answers</summary><?= render_answers($data) ?></details>
<?php endif; ?>
<div class="p-fields">
<?php foreach ($step['fields'] as $f) echo render_field($f, $data[$key][$f['name']] ?? null, '', !$editable); ?>
</div>
<?php if ($editable): ?>
<div class="p-actions">
<?php if ($i > 0): ?><button class="btn btn-outline" name="action" value="back" type="submit">Back</button><?php endif; ?>
<button class="btn btn-outline" name="action" value="save" type="submit">Save</button>
<?php if ($key === 'declaration'): ?>
<button class="btn btn-amber" name="action" value="submit" type="submit"><?= $app['ref'] ? 'Resubmit application' : 'Submit application' ?></button>
<?php else: ?>
<button class="btn btn-blue" name="action" value="next" type="submit">Save and continue</button>
<?php endif; ?>
</div>
<?php endif; ?>
</form>
</div>
</div>
<?php page_footer();
