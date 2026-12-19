<?php /* build 7 */
require 'db-connect.php';
require 'parts.php';
if (!uid()) go('login.php');
$o = row('SELECT * FROM orders WHERE id=? AND user_id=?', 'ii', [(int)get('id'), uid()]); if (!$o) go('account.php');
$lines = rows('SELECT * FROM order_items WHERE order_id=?', 'i', [(int)$o['id']]);
$title = 'Order placed – Pyne'; $plain = true; include 'header.php';
?>
<div class="page thin done"><div class="tick"><?= icon('check') ?></div><h1>Thanks, <?= e(strtok($o['ship_name'], ' ')) ?>. Your order is in.</h1><p>Order #<?= (int)$o['id'] ?> is going to <?= e($o['ship_address']) ?>, <?= e($o['ship_city']) ?>, <?= e($o['ship_state']) ?> <?= e($o['ship_zip']) ?>. This was a test order, so nothing was charged.</p>
<div class="panel"><ul class="lines mini"><?php foreach ($lines as $l): ?><li><span class="lt"><?= img(ok_img($l['image']) ?: FILLER) ?></span><div class="li"><?= e($l['name']) ?><small><?= e(($l['opt'] ? $l['opt'] . ', ' : '') . 'qty ' . $l['qty']) ?></small></div><b class="lp"><?= money($l['price'] * $l['qty']) ?></b></li><?php endforeach; ?></ul>
<?= sums(['sub' => $o['subtotal'], 'ship' => $o['shipping'], 'off' => $o['discount'], 'coupon' => ['label' => $o['coupon_label']], 'total' => $o['total']]) ?></div>
<p class="acts2"><a class="btn big" href="index.php">Keep shopping</a><a class="btn ghost big" href="account.php">See your orders</a></p></div>
<?php include 'footer.php'; ?>
