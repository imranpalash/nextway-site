<?php
declare(strict_types=1);

/**
 * Private file storage on the hosting disk.
 * Files live in storage_dir (outside public_html), under one folder per application,
 * with random names. They are only ever sent to a browser by file.php after a permission check.
 */

const ALLOWED_MIME = [
    'application/pdf' => 'pdf',
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
];

function storage_root(): string
{
    $dir = rtrim(portal_config()['storage_dir'], '/');
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0750, true)) throw new RuntimeException('Cannot create the upload folder. Check storage_dir in the portal config.');
    }
    // Second safety net in case the folder ever ends up inside public_html.
    $ht = $dir . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, "Require all denied\nOptions -Indexes\n<IfModule mod_php.c>\nphp_flag engine off\n</IfModule>\n");
    }
    return $dir;
}

function storage_path(array $app, string $storedName): string
{
    return storage_root() . '/' . app_folder($app) . '/' . $storedName;
}

function app_folder(array $app): string
{
    return 'app-' . (int)$app['id'];
}

function student_usage_bytes(int $applicationId): int
{
    return (int)q_val('SELECT COALESCE(SUM(size_bytes), 0) FROM documents WHERE application_id = ?', [$applicationId]);
}

/**
 * Validate and store one uploaded file. Returns the new document id or an error string.
 */
function store_upload(array $app, array $file, string $docType, string $label)
{
    $c = portal_config();
    if (!isset($file['error']) || is_array($file['error'])) return 'Please choose one file.';
    switch ($file['error']) {
        case UPLOAD_ERR_OK: break;
        case UPLOAD_ERR_NO_FILE: return 'Please choose a file to upload.';
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE: return 'That file is larger than ' . $c['max_file_mb'] . ' MB. Please make it smaller and try again.';
        default: return 'The upload did not finish. Please try again.';
    }
    $size = (int)$file['size'];
    if ($size <= 0) return 'That file is empty.';
    if ($size > $c['max_file_mb'] * 1048576) return 'That file is larger than ' . $c['max_file_mb'] . ' MB. Please make it smaller and try again.';
    if (student_usage_bytes((int)$app['id']) + $size > $c['max_student_mb'] * 1048576) {
        return 'You have reached the upload limit for one application. Please contact your counsellor.';
    }
    if (!is_uploaded_file($file['tmp_name'])) return 'The upload did not finish. Please try again.';

    // Decide the type from the file's contents, never from its name.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
    if (!isset(ALLOWED_MIME[$mime])) return 'Only PDF, JPG and PNG files can be uploaded.';
    $ext = ALLOWED_MIME[$mime];
    if ($ext === 'pdf') {
        $head = (string)file_get_contents($file['tmp_name'], false, null, 0, 5);
        if ($head !== '%PDF-') return 'That PDF file looks damaged. Please export it again and retry.';
    } else {
        if (@getimagesize($file['tmp_name']) === false) return 'That image looks damaged. Please try another file.';
    }

    $dir = storage_root() . '/' . app_folder($app);
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) return 'The file could not be saved. Please try again later.';
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $dir . '/' . $stored;

    if ($ext !== 'pdf' && reencode_image($file['tmp_name'], $dest, $ext)) {
        // re-saved copy written; hidden data in the original is dropped
    } elseif (!move_uploaded_file($file['tmp_name'], $dest)) {
        return 'The file could not be saved. Please try again later.';
    }
    @chmod($dest, 0640);
    $finalSize = (int)filesize($dest);

    $original = preg_replace('/[^\p{L}\p{N} ._()\-]+/u', '_', basename((string)$file['name']));
    $original = mb_substr($original !== '' ? $original : 'document.' . $ext, 0, 200);

    q('INSERT INTO documents (application_id, doc_type, label, original_name, stored_name, mime, size_bytes, status, uploaded_at) VALUES (?,?,?,?,?,?,?,?,?)',
        [$app['id'], $docType, mb_substr($label, 0, 100), $original, $stored, $mime, $finalSize, 'uploaded', now()]);
    return (int)db()->lastInsertId();
}

/** Re-save a JPG/PNG with GD, which drops anything hidden after or inside the image data. */
function reencode_image(string $src, string $dest, string $ext): bool
{
    if (!function_exists('imagecreatefromstring')) return false;
    $data = @file_get_contents($src);
    if ($data === false) return false;
    $info = @getimagesizefromstring($data);
    if (!$info || $info[0] * $info[1] > 40000000) return false; // skip absurdly large images
    $img = @imagecreatefromstring($data);
    if (!$img) return false;
    $ok = $ext === 'png' ? imagepng($img, $dest, 6) : imagejpeg($img, $dest, 90);
    imagedestroy($img);
    return $ok;
}

/** Send a stored document to the browser. Caller must have checked permission. */
function send_document(array $app, array $doc, bool $inline): void
{
    $path = storage_path($app, $doc['stored_name']);
    if (!is_file($path)) {
        http_response_code(404);
        exit('This file is missing from storage. Please ask the student to upload it again.');
    }
    $name = str_replace(['"', '\\'], '', $doc['original_name']);
    header_remove('Cache-Control');
    header('Content-Type: ' . $doc['mime']);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^\x20-\x7e]/', '_', $name) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('Cache-Control: private, no-store');
    if ($doc['mime'] !== 'application/pdf') header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'");
    readfile($path);
    exit;
}
