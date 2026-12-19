<?php /* build 5 */
require 'db-connect.php';
$w = uid() ? wallet() : []; $title = 'Coupons – Pyne'; include 'header.php'; $cps = collectible();
?>
<div class="page wide"><h1>Coupons</h1>
<?php if ($cps): ?><section><h2>Ready to collect</h2><div class="tickets"><?php foreach ($cps as $c) echo ticket_html($c) . 'Good for ' . (int)$c['days'] . ' days</small></div><button type="button" class="btn" data-collect="' . (int)$c['id'] . '"' . ($c['have'] ? ' disabled' : '') . '>' . ($c['have'] ? 'Collected' : 'Collect') . '</button></div>'; ?></div></section><?php endif; ?>
<section><h2>Yours</h2><?php if (!uid()): ?><p class="hint"><a href="login.php?next=coupons.php">Sign in</a> to see your coupons.</p><?php elseif (!$w): ?><p class="hint">You don’t have any yet. Collect one above, or <a href="drop.php" data-open="drop">play the Daily Drop</a>.</p><?php else: ?><div class="tickets"><?php foreach ($w as $c) echo ticket_html($c) . 'Use by ' . date('F j', strtotime($c['expires_at'])) . '</small></div></div>'; ?></div><p class="hint">One coupon per order. We pick the one that saves you the most, and you can change it in your cart.</p><?php endif; ?></section></div>
<?php include 'footer.php'; ?>
