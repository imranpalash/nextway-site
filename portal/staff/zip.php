<?php
/** Download every current file of one application as a ZIP, named by document type. */
require dirname(__DIR__) . '/lib/bootstrap.php';
$staff = require_staff();

$app = q_one('SELECT * FROM applications WHERE id = ?', [(int)($_GET['id'] ?? 0)]);
if (!$app) { http_response_code(404); exit('Application not found.'); }
if (!class_exists('ZipArchive')) { http_response_code(500); exit('ZIP support is not enabled on this server. Turn on the "zip" extension in cPanel > Select PHP Version.'); }
$student = q_one('SELECT name FROM students WHERE id = ?', [$app['student_id']]);
$docs = q_all('SELECT * FROM documents WHERE application_id = ? AND removed_at IS NULL ORDER BY doc_type, uploaded_at', [$app['id']]);
if (!$docs) { flash('error', 'There are no files to download.'); redirect('/portal/staff/application.php?id=' . $app['id']); }

$safe = fn(string $s) => trim(preg_replace('/[^\p{L}\p{N} ._()\-]+/u', '_', $s), ' ._') ?: 'file';
$base = $safe(($app['ref'] ?: 'draft-' . $app['id']) . ' ' . $student['name']);
$tmp = tempnam(sys_get_temp_dir(), 'nwzip');
$zip = new ZipArchive();
if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) { http_response_code(500); exit('Could not build the ZIP file.'); }
$used = [];
$i = 0;
foreach ($docs as $d) {
    $path = storage_path($app, $d['stored_name']);
    if (!is_file($path)) continue;
    $label = $d['label'] ?: (DOC_TYPES[$d['doc_type']][0] ?? $d['doc_type']);
    $name = sprintf('%02d %s - %s', ++$i, $safe($label), $safe($d['original_name']));
    while (isset($used[$name])) $name = preg_replace('/(\.\w+)?$/', '-' . $i . '$1', $name, 1);
    $used[$name] = true;
    $zip->addFile($path, $base . '/' . $name);
}
$zip->close();
audit('staff', (int)$staff['id'], 'download_zip', (int)$app['id'], $i . ' files');

header_remove('Cache-Control');
header('Content-Type: application/zip');
header('Content-Length: ' . filesize($tmp));
header('Content-Disposition: attachment; filename="' . preg_replace('/[^\x20-\x7e]/', '_', $base) . '.zip"; filename*=UTF-8\'\'' . rawurlencode($base . '.zip'));
header('Cache-Control: private, no-store');
readfile($tmp);
@unlink($tmp);
