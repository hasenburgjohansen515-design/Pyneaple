<?php
require 'db-connect.php';
if (empty($_SESSION['uid'])) go('login.php');
$id = (int)($_GET['id'] ?? 0);
$o = rows('SELECT * FROM orders WHERE id=? AND user_id=?', 'ii', [$id, (int)$_SESSION['uid']])[0] ?? null;
if (!$o) go('index.php');
$lines = rows('SELECT * FROM order_items WHERE order_id=?', 'i', [$id]);
$title = 'Order placed – Pyne';
include 'header.php';
?>
<section class="sec narrow">
<div class="sh"><h2>Thanks, your order is in</h2></div>
<p class="flash ok">Order #<?= (int)$o['id'] ?> is saved and marked <?= e($o['status']) ?>.</p>
<div class="box sum">
<?php foreach ($lines as $l): ?><p><span><?= e($l['name']) ?> × <?= (int)$l['qty'] ?></span><span><?= money($l['price'] * $l['qty']) ?></span></p><?php endforeach; ?>
<p><span>Shipping</span><span><?= $o['shipping'] > 0 ? money($o['shipping']) : 'Free' ?></span></p>
<p class="tot"><span>Total</span><span><?= money($o['total']) ?></span></p>
<p class="st">Ships to <?= e($o['ship_name']) ?>, <?= e($o['ship_address']) ?>, <?= e($o['ship_city']) ?>, <?= e($o['ship_state']) ?> <?= e($o['ship_zip']) ?></p>
</div>
<p style="margin-top:14px"><a class="btn" href="index.php">Keep shopping</a></p>
</section>
<?php include 'footer.php'; ?>
