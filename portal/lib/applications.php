<?php
declare(strict_types=1);

function app_data(array $app): array
{
    $d = json_decode($app['form_data'] ?: '{}', true);
    return is_array($d) ? $d : [];
}

/** The student's current application; created on first use. */
function student_application(array $student): array
{
    $app = q_one('SELECT * FROM applications WHERE student_id = ? ORDER BY id DESC LIMIT 1', [$student['id']]);
    if ($app) return $app;
    $data = ['contact' => ['email' => $student['email'], 'mobile' => $student['phone']], 'personal' => ['full_name' => $student['name']]];
    q('INSERT INTO applications (student_id, stage, form_data, created_at, updated_at) VALUES (?,?,?,?,?)',
        [$student['id'], 'draft', json_encode($data, JSON_UNESCAPED_UNICODE), now(), now()]);
    return q_one('SELECT * FROM applications WHERE id = ?', [(int)db()->lastInsertId()]);
}

function save_app_data(array $app, array $data): void
{
    $cols = summary_columns($data);
    q('UPDATE applications SET form_data = ?, level = ?, countries = ?, intake = ?, office = ?, updated_at = ? WHERE id = ?',
        [json_encode($data, JSON_UNESCAPED_UNICODE), $cols['level'], $cols['countries'], $cols['intake'], $cols['office'], now(), $app['id']]);
}

function student_can_edit(array $app): bool
{
    return in_array($app['stage'], STUDENT_EDITABLE_STAGES, true);
}

function student_can_upload(array $app): bool
{
    return in_array($app['stage'], STUDENT_UPLOAD_STAGES, true);
}

/** Lists required document types with no current file. */
function missing_documents(array $app): array
{
    $have = array_column(q_all('SELECT DISTINCT doc_type FROM documents WHERE application_id = ? AND removed_at IS NULL', [$app['id']]), 'doc_type');
    $missing = [];
    foreach (DOC_TYPES as $k => [$label, $required]) {
        if ($required && !in_array($k, $have, true)) $missing[] = $label;
    }
    return $missing;
}

function submit_application(array $app, array $student): void
{
    $first = $app['ref'] === null;
    $ref = $app['ref'] ?? sprintf('NW-%s-%04d', date('Y'), $app['id']);
    q('UPDATE applications SET stage = ?, ref = ?, submitted_at = COALESCE(submitted_at, ?), updated_at = ? WHERE id = ?',
        ['submitted', $ref, now(), now(), $app['id']]);
    q('INSERT INTO stage_history (application_id, stage, message, staff_id, created_at) VALUES (?,?,?,?,?)',
        [$app['id'], 'submitted', $first ? 'Submitted by the student.' : 'Updated and resubmitted by the student.', null, now()]);
    audit('student', (int)$student['id'], $first ? 'submit' : 'resubmit', (int)$app['id']);

    $data = app_data($app);
    $office = portal_config()['office_email'];
    send_mail($student['email'], "We have received your application $ref",
        "Hello {$student['name']},\n\nThank you. We have received your study abroad application ($ref). "
        . "A counsellor will review it and contact you. You can check its progress at any time:\n\n" . abs_url('/portal/'));
    send_mail($office, ($first ? 'New' : 'Resubmitted') . " portal application $ref – {$student['name']}",
        "Application: $ref\nStudent: {$student['name']}\nPhone: {$student['phone']}\nEmail: {$student['email']}\n"
        . 'Level: ' . ($data['plan']['level'] ?? '') . "\nCountries: " . implode(', ', $data['plan']['countries'] ?? [])
        . "\nOffice: " . ($data['contact']['office'] ?? '') . "\n\nOpen it: " . abs_url('/portal/staff/application.php?id=' . $app['id']));
}

function change_stage(array $app, string $stage, string $message, array $staff): void
{
    q('UPDATE applications SET stage = ?, updated_at = ? WHERE id = ?', [$stage, now(), $app['id']]);
    q('INSERT INTO stage_history (application_id, stage, message, staff_id, created_at) VALUES (?,?,?,?,?)',
        [$app['id'], $stage, $message, $staff['id'], now()]);
    audit('staff', (int)$staff['id'], 'stage:' . $stage, (int)$app['id']);
    $student = q_one('SELECT * FROM students WHERE id = ?', [$app['student_id']]);
    if ($student) {
        $body = "Hello {$student['name']},\n\nYour application {$app['ref']} is now: " . stage_label($stage) . ".\n\n" . STAGES[$stage][1] . "\n";
        if ($message !== '') $body .= "\nMessage from your counsellor:\n$message\n";
        $body .= "\nSee your application: " . abs_url('/portal/');
        send_mail($student['email'], "Application {$app['ref']}: " . stage_label($stage), $body);
    }
}
