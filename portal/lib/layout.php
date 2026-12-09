<?php
declare(strict_types=1);

function page_header(string $title, string $area = 'public', ?array $user = null): void
{
    $nav = [];
    if ($area === 'student' && $user) {
        $nav = ['/portal/' => 'Dashboard', '/portal/application.php' => 'Application form', '/portal/documents.php' => 'Documents'];
    } elseif ($area === 'staff' && $user) {
        $nav = ['/portal/staff/' => 'Applications'];
        if ($user['role'] === 'admin') {
            $nav['/portal/staff/users.php'] = 'Staff';
            $nav['/portal/staff/activity.php'] = 'Activity';
            $nav['/portal/staff/retention.php'] = 'Retention';
            $nav['/portal/staff/email-test.php'] = 'Test email';
        }
    }
    $here = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> | Nextway <?= $area === 'staff' ? 'Staff' : 'Student Portal' ?></title>
<link rel="icon" type="image/png" sizes="32x32" href="/assets/img/favicon-32.png">
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/portal/portal.css">
</head>
<body class="portal <?= $area === 'staff' ? 'portal-staff' : '' ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="p-header">
<div class="container p-nav">
<a class="p-brand" href="<?= $area === 'staff' ? '/portal/staff/' : '/portal/' ?>"><img src="/assets/img/logo.webp" alt="" width="40" height="40"><span><b>Nextway</b><small><?= $area === 'staff' ? 'Staff area' : 'Student portal' ?></small></span></a>
<?php if ($nav): ?>
<nav class="p-links" aria-label="Portal">
<?php foreach ($nav as $href => $label): ?><a href="<?= e($href) ?>"<?= $here === $href ? ' aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
</nav>
<?php endif; ?>
<div class="p-user">
<?php if ($user): ?>
<span class="p-name"><?= e($user['name']) ?></span>
<form method="post" action="<?= $area === 'staff' ? '/portal/staff/logout.php' : '/portal/logout.php' ?>"><?= csrf_field() ?><button class="p-signout" type="submit">Sign out</button></form>
<?php else: ?>
<a href="/">Back to website</a>
<?php endif; ?>
</div>
</div>
</header>
<main id="main" class="p-main">
<div class="container">
<?php foreach (take_flashes() as [$type, $msg]): ?>
<div class="p-flash <?= e($type) ?>" role="status"><?= e($msg) ?></div>
<?php endforeach;
}

function page_footer(): void
{
    ?></div>
</main>
<footer class="p-footer"><div class="container">
<span>© <?= date('Y') ?> Nextway Education Consultancy</span>
<span><a href="/privacy/">Privacy</a> · <a href="/contact/">Contact</a> · Help: <a href="tel:+8801607645595">+880 1607 645595</a></span>
</div></footer>
<script src="/portal/portal.js" defer></script>
</body>
</html>
<?php
}

/** Render one form field from form_schema.php. $prefix lets table cells nest their names. */
function render_field(array $f, $value, string $prefix = '', bool $readonly = false): string
{
    $name = $prefix === '' ? $f['name'] : $prefix . '[' . $f['name'] . ']';
    $id = 'f-' . preg_replace('/[^a-z0-9_]+/i', '-', $name);
    $req = !empty($f['required']) ? ' <span class="req" aria-hidden="true">*</span>' : '';
    $dis = $readonly ? ' disabled' : '';
    $hint = !empty($f['hint']) ? '<small class="hint" id="' . $id . '-h">' . e($f['hint']) . '</small>' : '';
    $desc = !empty($f['hint']) ? ' aria-describedby="' . $id . '-h"' : '';
    if ($value === null && isset($f['default'])) $value = $f['default'];

    switch ($f['type']) {
        case 'check':
            return '<label class="check p-check"><input type="checkbox" name="' . e($name) . '" value="1"' . ($value ? ' checked' : '') . $dis . '><span>' . e($f['label']) . $req . '</span></label>';
        case 'checkboxes':
            $vals = is_array($value) ? $value : [];
            $h = '<fieldset class="field p-boxes"' . (!empty($f['limit']) ? ' data-limit="' . (int)$f['limit'] . '"' : '') . '><legend>' . e($f['label']) . $req . '</legend><div class="p-box-grid">';
            foreach ($f['options'] as $opt) {
                $h .= '<label><input type="checkbox" name="' . e($name) . '[]" value="' . e($opt) . '"' . (in_array($opt, $vals, true) ? ' checked' : '') . $dis . '> ' . e($opt) . '</label>';
            }
            return $h . '</div>' . $hint . '</fieldset>';
        case 'table':
            $h = '<div class="p-table-wrap"><table class="p-table p-input-table"><caption>' . e($f['label']) . '</caption><thead><tr>';
            if (isset($f['rows'])) $h .= '<th scope="col">Qualification</th>';
            foreach ($f['columns'] as $c) $h .= '<th scope="col">' . e($c['label']) . '</th>';
            $h .= '</tr></thead><tbody>';
            $keys = isset($f['rows']) ? array_keys($f['rows']) : range(0, ($f['repeat'] ?? 1) - 1);
            foreach ($keys as $k) {
                $h .= '<tr>';
                if (isset($f['rows'])) {
                    $star = in_array($k, $f['required_rows'] ?? [], true) ? ' <span class="req" aria-hidden="true">*</span>' : '';
                    $h .= '<th scope="row">' . e($f['rows'][$k]) . $star . '</th>';
                }
                foreach ($f['columns'] as $c) {
                    $rowLabel = isset($f['rows']) ? $f['rows'][$k] : 'Row ' . ($k + 1);
                    $cell = $c; $cell['required'] = false; unset($cell['hint']);
                    $cell['aria'] = $rowLabel . ' ' . $c['label'];
                    $h .= '<td data-label="' . e($c['label']) . '">' . render_control($cell, $value[$k][$c['name']] ?? '', $name . '[' . $k . '][' . $c['name'] . ']', $readonly) . '</td>';
                }
                $h .= '</tr>';
            }
            return $h . '</tbody></table></div>';
        default:
            return '<div class="field' . (!empty($f['half']) ? ' half' : '') . '"><label for="' . $id . '">' . e($f['label']) . $req . '</label>'
                . render_control($f + ['id' => $id, 'desc' => $desc], $value ?? '', $name, $readonly) . $hint . '</div>';
    }
}

function render_control(array $f, $value, string $name, bool $readonly): string
{
    $id = isset($f['id']) ? ' id="' . e($f['id']) . '"' : '';
    $aria = isset($f['aria']) ? ' aria-label="' . e($f['aria']) . '"' : '';
    $dis = $readonly ? ' disabled' : '';
    $extra = $id . $aria . ($f['desc'] ?? '') . $dis;
    $value = is_string($value) ? $value : '';
    switch ($f['type']) {
        case 'select':
            $h = '<select name="' . e($name) . '"' . $extra . '><option value="">Choose…</option>';
            foreach ($f['options'] as $o) $h .= '<option' . ($o === $value ? ' selected' : '') . '>' . e($o) . '</option>';
            return $h . '</select>';
        case 'textarea':
            return '<textarea name="' . e($name) . '" maxlength="' . (int)($f['max'] ?? 1000) . '" rows="3"' . $extra . '>' . e($value) . '</textarea>';
        default:
            $type = in_array($f['type'], ['email', 'tel', 'date', 'number'], true) ? $f['type'] : 'text';
            $max = isset($f['max']) ? ' maxlength="' . (int)$f['max'] . '"' : '';
            $auto = ['full_name' => 'name', 'email' => 'email', 'mobile' => 'tel'][$f['name']] ?? '';
            return '<input type="' . $type . '" name="' . e($name) . '" value="' . e($value) . '"' . $max . ($auto ? ' autocomplete="' . $auto . '"' : '') . $extra . '>';
    }
}

/** Read-only display of a whole application (used by staff and on the student's summary). */
function render_answers(array $data): string
{
    $h = '';
    foreach (form_steps() as $key => $step) {
        if ($key === 'declaration') continue;
        $h .= '<section class="p-answers"><h3>' . e($step['title']) . '</h3>';
        $plain = '';
        foreach ($step['fields'] as $f) {
            $v = $data[$key][$f['name']] ?? null;
            if ($f['type'] === 'table') {
                $rows = '';
                $keys = isset($f['rows']) ? array_keys($f['rows']) : range(0, ($f['repeat'] ?? 1) - 1);
                foreach ($keys as $k) {
                    $r = $v[$k] ?? [];
                    if (!array_filter($r)) continue;
                    $rows .= '<tr>' . (isset($f['rows']) ? '<th scope="row">' . e($f['rows'][$k]) . '</th>' : '');
                    foreach ($f['columns'] as $c) $rows .= '<td>' . e($r[$c['name']] ?? '') . '</td>';
                    $rows .= '</tr>';
                }
                if ($rows === '') { $plain .= '<dt>' . e($f['label']) . '</dt><dd class="muted">Not given</dd>'; continue; }
                if ($plain) { $h .= '<dl class="p-dl">' . $plain . '</dl>'; $plain = ''; }
                $h .= '<div class="p-table-wrap"><table class="p-table"><thead><tr>' . (isset($f['rows']) ? '<th></th>' : '');
                foreach ($f['columns'] as $c) $h .= '<th scope="col">' . e($c['label']) . '</th>';
                $h .= '</tr></thead><tbody>' . $rows . '</tbody></table></div>';
                continue;
            }
            $shown = is_array($v) ? implode(', ', $v) : (string)$v;
            if ($f['type'] === 'date' && $shown !== '') $shown = fmt_date($shown);
            $plain .= '<dt>' . e($f['label']) . '</dt><dd' . ($shown === '' ? ' class="muted">Not given' : '>' . nl2br(e($shown))) . '</dd>';
        }
        if ($plain) $h .= '<dl class="p-dl">' . $plain . '</dl>';
        $h .= '</section>';
    }
    return $h;
}

function stage_badge(string $stage): string
{
    return '<span class="p-stage s-' . e($stage) . '">' . e(stage_label($stage)) . '</span>';
}

function doc_status_badge(array $d): string
{
    switch ($d['status']) {
        case 'approved': return '<span class="p-doc-st ok">Approved</span>';
        case 'reupload': return '<span class="p-doc-st bad" title="' . e($d['review_note']) . '">Upload again</span>';
        case 'deleted': return '<span class="p-doc-st">Deleted</span>';
        default: return '<span class="p-doc-st">Waiting for review</span>';
    }
}

function activity_label(string $action): string
{
    $map = ['register' => 'Signed up', 'verify_email' => 'Confirmed email', 'login' => 'Signed in', 'submit' => 'Submitted the application',
        'resubmit' => 'Resubmitted the application', 'upload' => 'Uploaded a document', 'remove_doc' => 'Removed a document',
        'view_app' => 'Opened the application', 'view_doc' => 'Viewed a document', 'download_doc' => 'Downloaded a document',
        'download_zip' => 'Downloaded all files (ZIP)', 'note' => 'Added a note', 'message' => 'Sent a message', 'assign' => 'Changed the counsellor',
        'doc_approved' => 'Approved a document', 'doc_reupload' => 'Asked for a document again', 'purge_files' => 'Deleted the files (retention)',
        'password_reset' => 'Reset password', 'staff_add' => 'Added a staff account', 'staff_disable' => 'Disabled a staff account',
        'staff_enable' => 'Enabled a staff account', 'staff_reset' => 'Sent a staff password reset', 'setup_admin' => 'Created the admin account',
        'export_csv' => 'Exported the application list', 'login_code_sent' => 'Was sent a sign-in code', 'login_code_failed' => 'Entered a wrong sign-in code', 'email_test' => 'Sent a test email'];
    if (strpos($action, 'stage:') === 0) return 'Changed stage to ' . stage_label(substr($action, 6));
    return $map[$action] ?? $action;
}
