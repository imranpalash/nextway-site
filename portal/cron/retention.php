<?php
/**
 * Deletes the files of applications closed longer ago than retention_months.
 * Run from cPanel > Cron Jobs (monthly), e.g.:
 *   /usr/local/bin/php /home/<cpanel-user>/public_html/portal/cron/retention.php
 * Refuses to run from a web browser.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/lib/bootstrap.php';
$apps = 0; $files = 0;
foreach (retention_due() as $app) { $files += purge_files($app, 'system', null); $apps++; }
echo date('Y-m-d H:i') . " retention: deleted $files files from $apps applications\n";
