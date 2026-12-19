<?php /* build 6 */
require 'db-connect.php';
$title = 'Help – Pyne'; include 'header.php'; $pr = drop_prizes(); $sum = max(1, array_sum(array_column($pr, 'weight'))); $mail = setting('email');
?>
<div class="page thin prose"><h1>Help</h1>
<h2 id="shipping">Shipping</h2><p>Shipping costs <?= money(setting('ship_fee')) ?> per order, and it’s free when your items add up to <?= money(setting('free_ship')) ?> or more before coupons. Each product page shows its own delivery window. Days are business days, so weekends don’t count. You can follow every order from <a href="account.php">your account</a>.</p>
<h2 id="returns">Returns</h2><p><?= (int)setting('return_days') > 0 ? 'You can return an item within ' . (int)setting('return_days') . ' days of getting it.' : 'We don’t accept returns right now.' ?><?= $mail ? ' To start, email <a href="mailto:' . e($mail) . '">' . e($mail) . '</a> with your order number.' : '' ?></p>
<h2 id="drop">Daily Drop rules</h2><ul>
<li>No purchase necessary. Buying something doesn’t give you more plays or better odds.</li>
<li>You must be 18 or older and have a Pyne account. One account per person.</li>
<li>You get 1 free play a day, and can claim up to <?= DROP_BONUS ?> free bonus plays a day. Every 7th day in a row adds one more. Days start at midnight, Central time.</li>
<li>Every play has the same odds: <?= e(implode(', ', array_map(function ($p) use ($sum) { return $p['label'] . ' ' . round($p['weight'] / $sum * 100, 1) . '%'; }, $pr))) ?>.</li>
<li>Prizes are Pyne store coupons. They have no cash value, can’t be sold or transferred, work once, and expire on the date shown. One coupon per order.</li>
<li>Void where prohibited by law.</li></ul>
<h2 id="privacy">Privacy</h2><p>We store your username, email, a scrambled version of your password, your orders and shipping addresses, your lists, reviews, questions, coupons and Daily Drop plays. We use them to run the store. One cookie keeps you signed in and remembers your cart. This store doesn’t use advertising trackers.</p>
<?php if ($mail): ?><h2 id="contact">Contact</h2><p>Email <a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a>.</p><?php endif; ?></div>
<?php include 'footer.php'; ?>
