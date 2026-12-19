<?php
require 'db-connect.php';
if (empty($_SESSION['uid'])) go('login.php?next=checkout.php');
[$items, $sub] = cart_items();
if (!$items) go('cart.php');
$ship = shipping($sub); $total = $sub + $ship;
$f = ['name' => '', 'address' => '', 'city' => '', 'state' => '', 'zip' => ''];
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $err = 'Your session expired. Please try again.'; }
    else {
        foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
        if (in_array('', $f, true)) $err = 'Please fill in every shipping field.';
        else {
            $conn->begin_transaction();
            $st = $conn->prepare('INSERT INTO orders (user_id, ship_name, ship_address, ship_city, ship_state, ship_zip, subtotal, shipping, total) VALUES (?,?,?,?,?,?,?,?,?)');
            $uid = (int)$_SESSION['uid'];
            $st->bind_param('isssssddd', $uid, $f['name'], $f['address'], $f['city'], $f['state'], $f['zip'], $sub, $ship, $total);
            $ok = $st->execute();
            $oid = $conn->insert_id;
            if ($ok) {
                $li = $conn->prepare('INSERT INTO order_items (order_id, product_id, name, price, qty) VALUES (?,?,?,?,?)');
                foreach ($items as $it) {
                    $pid = (int)$it['ID'];
                    $li->bind_param('iisdi', $oid, $pid, $it['Name'], $it['Price'], $it['qty']);
                    $ok = $ok && $li->execute();
                }
            }
            if ($ok) { $conn->commit(); unset($_SESSION['cart']); go('success.php?id=' . $oid); }
            $conn->rollback();
            $err = 'We couldn\'t place your order. Run schema.sql to make sure the orders tables exist, then try again.';
        }
    }
}
$title = 'Checkout – Pyne';
include 'header.php';
?>
<section class="sec">
<div class="sh"><h2>Checkout</h2></div>
<?php if ($err): ?><p class="flash err" role="alert"><?= e($err) ?></p><?php endif; ?>
<div class="cartwrap">
<form method="post" class="form"><?= csrf_field() ?>
<h3>Shipping address</h3>
<label>Full name<input name="name" value="<?= e($f['name']) ?>" autocomplete="name" required></label>
<label>Street address<input name="address" value="<?= e($f['address']) ?>" autocomplete="street-address" required></label>
<div class="two"><label>City<input name="city" value="<?= e($f['city']) ?>" autocomplete="address-level2" required></label>
<label>State<input name="state" value="<?= e($f['state']) ?>" autocomplete="address-level1" required></label></div>
<label>ZIP code<input name="zip" value="<?= e($f['zip']) ?>" autocomplete="postal-code" required></label>
<p class="note">Test checkout: no payment is taken yet. Your order is saved as “pending”.</p>
<button class="btn" type="submit">Place order · <?= money($total) ?></button>
</form>
<aside class="sum box"><h3>Your items</h3>
<?php foreach ($items as $it): ?><p><span><?= e($it['Name']) ?> × <?= $it['qty'] ?></span><span><?= money($it['line']) ?></span></p><?php endforeach; ?>
<p><span>Shipping</span><span><?= $ship ? money($ship) : 'Free' ?></span></p>
<p class="tot"><span>Total</span><span><?= money($total) ?></span></p></aside>
</div>
</section>
<?php include 'footer.php'; ?>
