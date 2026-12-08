<?php
/**
 * Nextway student portal — shared bootstrap.
 * Loads the private config (kept outside public_html), opens the database,
 * starts a hardened session and pulls in the helpers every page needs.
 */
declare(strict_types=1);

if (PHP_VERSION_ID < 80000) {
    http_response_code(500);
    exit('The student portal needs PHP 8.0 or newer. Change it in cPanel > MultiPHP Manager.');
}

define('PORTAL_ROOT', dirname(__DIR__));

function portal_config(): array
{
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $candidates = [];
    if (getenv('NEXTWAY_PORTAL_CONFIG')) $candidates[] = getenv('NEXTWAY_PORTAL_CONFIG');
    if (!empty($_SERVER['DOCUMENT_ROOT'])) $candidates[] = dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/')) . '/nextway_portal_config.php';
    $home = getenv('HOME');
    if ($home) $candidates[] = rtrim($home, '/') . '/nextway_portal_config.php';
    foreach ($candidates as $path) {
        if (is_file($path)) {
            $loaded = require $path;
            if (is_array($loaded)) {
                $defaults = require PORTAL_ROOT . '/config.sample.php';
                return $cfg = array_replace($defaults, $loaded);
            }
        }
    }
    http_response_code(503);
    exit('The student portal is not set up yet. See "Student portal" in README.md.');
}

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/mailer.php';
require __DIR__ . '/storage.php';
require __DIR__ . '/form_schema.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/applications.php';

$__cfg = portal_config();
date_default_timezone_set($__cfg['timezone']);

if (PHP_SAPI === 'cli') return; // cron scripts: no headers or session

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');

portal_session_start();
