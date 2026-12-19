<?php
require 'db-connect.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    if (!csrf_ok()) { http_response_code(400); $ajax ? exit(json_encode(['ok' => false])) : exit('Your session expired. Go back, refresh, and try again.'); }
    $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0); $qty = max(0, min(99, (int)($_POST['qty'] ?? 1)));
    if ($act === 'add' && rows('SELECT ID FROM products WHERE ID=?', 'i', [$id])) {
        $_SESSION['cart'][$id] = min(99, ($_SESSION['cart'][$id] ?? 0) + max(1, $qty));
    } elseif ($act === 'set') {
        if ($qty < 1) unset($_SESSION['cart'][$id]); else $_SESSION['cart'][$id] = $qty;
    } elseif ($act === 'remove') {
        unset($_SESSION['cart'][$id]);
    }
    if ($ajax) { header('Content-Type: application/json'); exit(json_encode(['ok' => true, 'count' => cart_count()])); }
    go('cart.php');
}
[$items, $sub] = cart_items();
$ship = shipping($sub);
$title = 'Your cart – Pyne';
include 'header.php';
?>
<section class="sec">
<div class="sh"><h2>Your cart</h2></div>
<?php if (!$items): ?>
<p class="empty">Your cart is empty. <a href="category.php"><u>Find something to buy</u></a>.</p>
<?php else: ?>
<div class="cartwrap">
<div>
<?php foreach ($items as $it): ?>
<div class="line">
<a class="lt" href="product.php?id=<?= (int)$it['ID'] ?>"><?= thumb($it) ?></a>
<div class="li"><a href="product.php?id=<?= (int)$it['ID'] ?>"><b><?= e($it['Name']) ?></b></a><div class="st"><?= money($it['Price']) ?> each</div>
<form method="post" class="qf"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$it['ID'] ?>">
<label>Qty <input type="number" name="qty" value="<?= $it['qty'] ?>" min="1" max="99"></label>
<button name="action" value="set" class="lnk">Update</button><button name="action" value="remove" class="lnk">Remove</button></form></div>
<div class="pr"><?= money($it['line']) ?></div>
</div>
<?php endforeach; ?>
</div>
<aside class="sum box">
<h3>Order summary</h3>
<p><span>Subtotal</span><span><?= money($sub) ?></span></p>
<p><span>Shipping</span><span><?= $ship ? money($ship) : 'Free' ?></span></p>
<?php if ($ship): ?><p class="st">Add <?= money(25 - $sub) ?> more for free shipping.</p><?php endif; ?>
<p class="tot"><span>Total</span><span><?= money($sub + $ship) ?></span></p>
<a class="btn" href="checkout.php" style="display:block;text-align:center">Check out</a>
</aside>
</div>
<?php endif; ?>
</section>
<?php include 'footer.php'; ?>
