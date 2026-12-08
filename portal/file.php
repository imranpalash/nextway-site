<?php
/**
 * The only way a stored document leaves the server.
 * Students get their own files; signed-in staff get any file. Everyone else gets 404.
 */
require __DIR__ . '/lib/bootstrap.php';

$id = (int)($_GET['id'] ?? 0);
$inline = !empty($_GET['view']);
$doc = $id > 0 ? q_one('SELECT * FROM documents WHERE id = ?', [$id]) : null;
$app = $doc ? q_one('SELECT * FROM applications WHERE id = ?', [$doc['application_id']]) : null;

$staff = session_user('staff');
$student = $staff ? null : session_user('student');

$allowed = false;
if ($doc && $app) {
    if ($staff) {
        $allowed = true;
    } elseif ($student && $student['email_verified_at'] && (int)$app['student_id'] === (int)$student['id'] && $doc['removed_at'] === null) {
        $allowed = true;
    }
}
if (!$allowed) {
    if (!$staff && !$student) redirect('/portal/login.php');
    http_response_code(404);
    exit('File not found.');
}
if ($staff) audit('staff', (int)$staff['id'], $inline ? 'view_doc' : 'download_doc', (int)$app['id'], (string)$doc['id']);
send_document($app, $doc, $inline);
