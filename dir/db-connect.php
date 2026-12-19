<?php
// Connects to the database, keeps its tables up to date, and loads the shared store code.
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
    if (!$st) return -1;
    if ($args) $st->bind_param($types, ...$args);
    $n = $st->execute() ? $st->affected_rows : -1;
    $st->close();
    return $n;
}

require __DIR__ . '/store.php';
require __DIR__ . '/migrate.php';
if ((int)setting('schema') < SCHEMA) migrate();
