<?php /* build 4 */
require 'db-connect.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) go('account.php');
$_SESSION = [];
session_destroy();
go('index.php');
