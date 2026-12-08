<?php
/**
 * Student portal settings — SAMPLE.
 *
 * Copy this file to /home/<cpanel-user>/nextway_portal_config.php (next to public_html,
 * NOT inside it), then fill in the database details. Keep the real file out of GitHub.
 * Any setting you leave out uses the value shown here.
 */
return [
    // MySQL database created in cPanel > MySQL Databases
    'db_dsn'  => 'mysql:host=localhost;dbname=CPANELUSER_portal;charset=utf8mb4',
    'db_user' => 'CPANELUSER_portal',
    'db_pass' => 'change-me',

    // Folder for uploaded files. Must be OUTSIDE public_html, e.g. /home/<cpanel-user>/nextway_portal_files
    'storage_dir' => '/home/CPANELUSER/nextway_portal_files',

    // Public address of the site, used in emailed links
    'base_url' => 'https://nextwayedu.com',

    // Email
    'office_email' => 'info@nextwayedu.com',          // gets a copy of every submitted application
    'from_email'   => 'no-reply@nextwayedu.com',      // must be an address on your own domain
    'mail_mode'    => 'mail',                          // 'mail' = send with PHP mail(); 'log' = write to mail_log (testing only)
    'mail_log'     => '',

    // Upload limits
    'max_file_mb'     => 10,
    'max_student_mb'  => 300,

    // Sign-in protection
    'login_max_attempts' => 5,
    'login_lock_minutes' => 15,
    'staff_idle_minutes' => 30,
    'student_idle_minutes' => 120,

    // Staff sign-in: after the password, also ask for a 6-digit code sent by email.
    // Turn on only once you have checked that portal emails arrive reliably.
    'staff_login_code' => false,

    // Retention: documents of applications closed this many months ago can be deleted
    // (Staff area > Retention, or the cron script portal/cron/retention.php).
    'retention_months' => 12,

    'timezone' => 'Asia/Dhaka',
];
