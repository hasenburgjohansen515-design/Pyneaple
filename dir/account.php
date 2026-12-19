<?php /* build 5 */
require 'db-connect.php';
require 'parts.php';
if (!uid()) go('login.php?next=account.php');
$orders = rows('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 50', 'i', [uid()]);
$title = 'Your account – Pyne'; include 'header.php';
?>
<div class="page"><div class="sh"><h1>Hi, <?= e($_SESSION['username']) ?></h1><form method="post" action="logout.php"><?= csrf_field() ?><button class="lnk">Sign out</button></form></div>
<nav class="quickl"><a href="lists.php"><?= icon('heart') ?><b>Watchlist</b><span><?= count(saved_ids()) ?> saved</span></a><a href="coupons.php"><?= icon('cone') ?><b>Coupons</b><span><?= count(wallet()) ?> ready to use</span></a><a href="drop.php"><?= icon('snow') ?><b>Daily Drop</b><span><?= (drop_state()['streak'] ?? 0) ?> day streak</span></a></nav>
<h2>Your orders</h2>
<?php if (!$orders): ?><div class="empty"><img src="assets/img/parcel-s.webp" alt="" width="180" height="180"><h3>No orders yet</h3><p>When you place one, you can follow it here.</p><a class="btn" href="category.php?sort=deals">Shop deals</a></div><?php endif; ?>
<?php $steps = ['pending' => 'Placed', 'packed' => 'Packed', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
foreach ($orders as $o): $at = array_search($o['status'], array_keys($steps)); ?>
<section class="order"><header><div><b>Order #<?= (int)$o['id'] ?></b><span><?= date('F j, Y', strtotime($o['created_at'])) ?></span></div><b><?= money($o['total']) ?></b></header>
<?php if ($o['status'] === 'cancelled'): ?><p class="flash err">This order was cancelled.</p><?php else: ?><ol class="steps"><?php foreach (array_values($steps) as $i => $s): ?><li class="<?= $i <= (int)$at ? 'on' : '' ?>"><?= $s ?></li><?php endforeach; ?></ol><?php endif; ?>
<?php if ($o['tracking'] !== ''): ?><p class="hint">Tracking: <?= e($o['tracking']) ?></p><?php endif; ?>
<ul class="lines mini"><?php foreach (rows('SELECT * FROM order_items WHERE order_id=?', 'i', [(int)$o['id']]) as $l): ?><li><a class="lt" href="product.php?id=<?= (int)$l['product_id'] ?>"><?= img(ok_img($l['image']) ?: FILLER) ?></a><div class="li"><a href="product.php?id=<?= (int)$l['product_id'] ?>"><?= e($l['name']) ?></a><small><?= e(($l['opt'] ? $l['opt'] . ', ' : '') . 'qty ' . $l['qty']) ?></small></div><?php if (in_array($o['status'], ['shipped', 'delivered'], true)): ?><a class="lnk" href="product.php?id=<?= (int)$l['product_id'] ?>#write">Write a review</a><?php endif; ?></li><?php endforeach; ?></ul></section>
<?php endforeach; ?></div>
<?php include 'footer.php'; ?>
