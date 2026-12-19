<?php /* build 6 */
require 'db-connect.php';
require 'parts.php';
$title = 'Daily Drop – Pyne'; $plain = true; include 'header.php';
?>
<div class="page thin dropp" id="droppage"><h1>Daily Drop</h1><div data-droproot><?= drop_panel() ?></div></div>
<?php include 'footer.php'; ?>
