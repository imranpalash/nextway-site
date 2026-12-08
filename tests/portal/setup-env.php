<?php
/**
 * Creates a throwaway SQLite database, upload folder and config for the automated tests.
 * Usage: php setup-env.php <work dir>   (prints the config path)
 */
$dir = rtrim($argv[1] ?? '', '/');
if ($dir === '' || !is_dir($dir)) { fwrite(STDERR, "usage: php setup-env.php <existing work dir>\n"); exit(1); }
// Default: SQLite. Set PORTAL_TEST_MYSQL_DSN (+ _USER, _PASS) to run against an empty MySQL/MariaDB database instead.
$mysql = getenv('PORTAL_TEST_MYSQL_DSN');
if ($mysql) {
    $dsn = $mysql; $user = getenv('PORTAL_TEST_MYSQL_USER') ?: ''; $pass = getenv('PORTAL_TEST_MYSQL_PASS') ?: '';
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) $pdo->exec("DROP TABLE `$t`");
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    $pdo->exec(file_get_contents(__DIR__ . '/../../portal/sql/schema.mysql.sql'));
} else {
    $db = "$dir/portal.sqlite";
    @unlink($db);
    $dsn = "sqlite:$db"; $user = ''; $pass = '';
    $pdo = new PDO($dsn);
    $pdo->exec(file_get_contents(__DIR__ . '/../../portal/sql/schema.sqlite.sql'));
}
@mkdir("$dir/files", 0750, true);
file_put_contents("$dir/mail.log", '');
$config = "$dir/config.php";
file_put_contents($config, '<?php return ' . var_export([
    'db_dsn' => $dsn,
    'db_user' => $user,
    'db_pass' => $pass,
    'storage_dir' => "$dir/files",
    'base_url' => 'http://127.0.0.1:' . (getenv('PORTAL_TEST_PORT') ?: '8765'),
    'office_email' => 'office@example.test',
    'mail_mode' => 'log',
    'mail_log' => "$dir/mail.log",
    'max_file_mb' => 2,
    'max_student_mb' => 5,
], true) . ';');
echo $config, "\n";
