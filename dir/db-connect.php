<?php /* build 7 */
// Connects to the database, keeps its tables up to date, and loads the shared store code.
// If a page crashes, show a readable message (and reload by itself) instead of a blank error.
// The usual cause is opening the site while a push is still copying files.
register_shutdown_function(function () {
    $x = error_get_last();
    if (!$x || !in_array($x['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) return;
    while (ob_get_level()) ob_end_clean();
    if (!headers_sent()) { http_response_code(503); header('Retry-After: 30'); header('Content-Type: text/html; charset=utf-8'); }
    $m = preg_replace('#(/[^\s/:]+)+/#', '', strtok($x['message'], "\n"));
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta http-equiv="refresh" content="30"><title>Pyne is updating</title><body style="font:18px/1.5 system-ui;background:#0f4c45;color:#fff;display:grid;place-content:center;min-height:90vh;text-align:center;padding:24px"><h1>Pyne is updating</h1><p>This page will try again in 30 seconds.</p><p style="opacity:.7;font-size:14px">' . htmlspecialchars(substr($m, 0, 220) . ' [' . basename($x['file']) . ' line ' . $x['line'] . ', PHP ' . PHP_VERSION . ']') . '</p>';
});
ob_start();   // hold the page until it's complete, so a crash never shows half of one
date_default_timezone_set('America/Chicago');
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https, 'path' => '/']);
    session_start();
}
$cfg = __DIR__ . '/config.local.php';
if (!is_file($cfg)) {
    http_response_code(500);
    exit('Setup needed: copy config.sample.php to config.local.php and fill in your database login.');
}
require $cfg;
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    exit('Could not connect to the database. Check config.local.php.');
}
$conn->set_charset('utf8mb4');

// Run a prepared query and return all rows.
$db_error = '';
function rows($sql, $types = '', $args = []) {
    global $conn;
    $st = $conn->prepare($sql);
    if (!$st) return [];
    if ($args) $st->bind_param($types, ...$args);
    $st->execute();
    $r = $st->get_result();
    $out = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $out;
}
function row($sql, $types = '', $args = []) { return rows($sql, $types, $args)[0] ?? null; }
// Run a prepared change and return how many rows it touched (-1 if it failed).
function run($sql, $types = '', $args = []) {
    global $conn;
    $st = $conn->prepare($sql);
    if (!$st) { $GLOBALS['db_error'] = $conn->error; return -1; }
    if ($args) $st->bind_param($types, ...$args);
    $n = $st->execute() ? $st->affected_rows : -1;
    if ($n < 0) $GLOBALS['db_error'] = $st->error;
    $st->close();
    return $n;
}

require __DIR__ . '/store.php';
// If this file hasn't finished copying yet, the store still runs and the update happens on a later visit.
@include __DIR__ . '/database.php';
if (defined('SCHEMA') && function_exists('migrate') && (int)setting('schema') < SCHEMA) migrate();
