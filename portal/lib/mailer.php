<?php
declare(strict_types=1);

/** Plain-text email from the portal. Uses PHP mail(), like the contact form. */
function send_mail(string $to, string $subject, string $body): bool
{
    $c = portal_config();
    $to = str_replace(["\r", "\n"], '', $to);
    $body .= "\n\n--\nNextway Education Consultancy\n" . abs_url('/portal/') . "\nThis is an automatic message; replies are not read. Call or WhatsApp +880 1607 645595.\n";
    if ($c['mail_mode'] === 'log') {
        $line = json_encode(['to' => $to, 'subject' => $subject, 'body' => $body, 'at' => now()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        return (bool)file_put_contents($c['mail_log'], $line, FILE_APPEND | LOCK_EX);
    }
    $headers = 'From: Nextway Education <' . $c['from_email'] . ">\r\n"
        . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
}

function send_verification_email(array $student): void
{
    $token = create_token('student', (int)$student['id'], 'verify', 60 * 48);
    send_mail($student['email'], 'Confirm your email for the Nextway student portal',
        "Hello {$student['name']},\n\nPlease confirm your email address to start your application:\n\n"
        . abs_url('/portal/verify.php?token=' . $token) . "\n\nThis link works for 48 hours. If you did not sign up, you can ignore this email.");
}
