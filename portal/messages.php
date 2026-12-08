<?php
/** Student sends a message to their counsellor (form on the dashboard). */
require __DIR__ . '/lib/bootstrap.php';
$student = require_student();
if (is_post()) {
    require_csrf();
    $app = student_application($student);
    $body = mb_substr(trim((string)($_POST['body'] ?? '')), 0, 3000);
    $recent = (int)q_val("SELECT COUNT(*) FROM messages WHERE application_id = ? AND sender_type = 'student' AND created_at > ?",
        [$app['id'], date('Y-m-d H:i:s', time() - 3600)]);
    if ($body === '') {
        flash('error', 'Please write a message first.');
    } elseif ($recent >= 10) {
        flash('error', 'You have sent many messages in the last hour. Please wait for a reply, or call +880 1607 645595.');
    } else {
        add_message($app, 'student', null, $body);
        flash('success', 'Message sent. Your counsellor will reply here and by email.');
    }
}
redirect('/portal/#messages');
