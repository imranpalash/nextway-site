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

/** Lists required document types with no usable file (removed and re-upload-needed files don't count). */
function missing_documents(array $app): array
{
    $have = array_column(q_all("SELECT DISTINCT doc_type FROM documents WHERE application_id = ? AND removed_at IS NULL AND status <> 'reupload'", [$app['id']]), 'doc_type');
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
    // closed_at starts the retention clock; reopening clears it
    q('UPDATE applications SET stage = ?, closed_at = ?, updated_at = ? WHERE id = ?',
        [$stage, $stage === 'closed' ? ($app['closed_at'] ?: now()) : null, now(), $app['id']]);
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

/* ---------- Document review ---------- */

function review_document(array $app, array $doc, string $decision, string $note, array $staff): void
{
    $status = $decision === 'approve' ? 'approved' : 'reupload';
    q('UPDATE documents SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ?',
        [$status, $status === 'approved' ? '' : $note, $staff['id'], now(), $doc['id']]);
    audit('staff', (int)$staff['id'], 'doc_' . $status, (int)$app['id'], (string)$doc['id']);
    if ($status === 'reupload') {
        $student = q_one('SELECT * FROM students WHERE id = ?', [$app['student_id']]);
        $label = $doc['label'] ?: (DOC_TYPES[$doc['doc_type']][0] ?? 'Document');
        if ($student) send_mail($student['email'], "Please upload your $label again",
            "Hello {$student['name']},\n\nYour counsellor has looked at \"{$doc['original_name']}\" ($label) and needs a new copy.\n\nReason: $note\n\n"
            . "Please upload it again here: " . abs_url('/portal/documents.php'));
    }
}

/* ---------- Messages ---------- */

function add_message(array $app, string $senderType, ?array $staff, string $body): void
{
    q('INSERT INTO messages (application_id, sender_type, staff_id, body, created_at) VALUES (?,?,?,?,?)',
        [$app['id'], $senderType, $staff['id'] ?? null, $body, now()]);
    q('UPDATE applications SET updated_at = ? WHERE id = ?', [now(), $app['id']]);
    $student = q_one('SELECT * FROM students WHERE id = ?', [$app['student_id']]);
    $ref = $app['ref'] ?: 'draft #' . $app['id'];
    if ($senderType === 'staff') {
        audit('staff', (int)$staff['id'], 'message', (int)$app['id']);
        send_mail($student['email'], 'New message from your Nextway counsellor',
            "Hello {$student['name']},\n\n{$staff['name']} wrote:\n\n$body\n\nReply in the portal: " . abs_url('/portal/'));
    } else {
        audit('student', (int)$student['id'], 'message', (int)$app['id']);
        $to = portal_config()['office_email'];
        if ($app['counsellor_id']) {
            $c = q_one('SELECT email FROM staff WHERE id = ? AND active = 1', [$app['counsellor_id']]);
            if ($c) $to = $c['email'];
        }
        send_mail($to, "Message from {$student['name']} ($ref)",
            "{$student['name']} wrote:\n\n$body\n\nOpen the application: " . abs_url('/portal/staff/application.php?id=' . $app['id']));
    }
}

function app_messages(int $appId): array
{
    return q_all('SELECT m.*, st.name AS staff_name FROM messages m LEFT JOIN staff st ON st.id = m.staff_id WHERE m.application_id = ? ORDER BY m.id', [$appId]);
}

/** Mark messages from the other side as read. */
function mark_read(int $appId, string $fromType): void
{
    q('UPDATE messages SET read_at = ? WHERE application_id = ? AND sender_type = ? AND read_at IS NULL', [now(), $appId, $fromType]);
}

function render_messages(array $messages, string $viewer): string
{
    if (!$messages) return '<p class="muted">No messages yet.</p>';
    $h = '<ol class="p-msgs">';
    foreach ($messages as $m) {
        $mine = $m['sender_type'] === $viewer;
        $who = $m['sender_type'] === 'staff' ? ($m['staff_name'] ?? 'Nextway') : ($viewer === 'staff' ? 'Student' : 'You');
        if ($viewer === 'staff' && $m['sender_type'] === 'staff') $who = $m['staff_name'] ?? 'Former staff';
        $h .= '<li class="' . ($mine ? 'mine' : 'theirs') . '"><div class="p-msg-body">' . nl2br(e($m['body'])) . '</div><small class="muted">' . e($who) . ' · ' . e(fmt_date($m['created_at'], true)) . '</small></li>';
    }
    return $h . '</ol>';
}

/* ---------- Retention ---------- */

/** Closed applications whose files are due for deletion. */
function retention_due(): array
{
    $cut = date('Y-m-d H:i:s', strtotime('-' . (int)portal_config()['retention_months'] . ' months'));
    return q_all("SELECT a.*, s.name AS student_name,
            (SELECT COUNT(*) FROM documents d WHERE d.application_id = a.id) AS doc_count
        FROM applications a JOIN students s ON s.id = a.student_id
        WHERE a.stage = 'closed' AND a.closed_at IS NOT NULL AND a.closed_at < ? AND a.files_purged_at IS NULL
        ORDER BY a.closed_at", [$cut]);
}

/** Delete every stored file of an application from disk. The form answers and history are kept. */
function purge_files(array $app, string $actorType, ?int $actorId): int
{
    $n = 0;
    foreach (q_all('SELECT * FROM documents WHERE application_id = ?', [$app['id']]) as $d) {
        $path = storage_path($app, $d['stored_name']);
        if (is_file($path) && @unlink($path)) $n++;
    }
    @rmdir(storage_root() . '/' . app_folder($app));
    q("UPDATE documents SET removed_at = COALESCE(removed_at, ?), status = 'deleted' WHERE application_id = ?", [now(), $app['id']]);
    q('UPDATE applications SET files_purged_at = ? WHERE id = ?', [now(), $app['id']]);
    audit($actorType, $actorId, 'purge_files', (int)$app['id'], "$n files");
    return $n;
}
