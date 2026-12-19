<?php /* build 7 */
require 'db-connect.php';
require 'parts.php';
if (!uid()) go('login.php?next=checkout.php');
$t = cart_totals(); if (!$t['items']) go('cart.php');
$last = row('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 1', 'i', [uid()]);
$f = ['name' => $last['ship_name'] ?? '', 'address' => $last['ship_address'] ?? '', 'city' => $last['ship_city'] ?? '', 'state' => $last['ship_state'] ?? '', 'zip' => $last['ship_zip'] ?? ''];
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['name' => 120, 'address' => 255, 'city' => 100, 'state' => 50, 'zip' => 20] as $k => $m) $f[$k] = post($k, $m);
    if (!csrf_ok()) $err = 'Your session expired. Try again.';
    elseif (in_array('', $f, true)) $err = 'Fill in every address field.';
    elseif (abs((float)post('expect') - $t['total']) > 0.004) $err = 'Your total changed to ' . money($t['total']) . '. Check it and place the order again.';
    else {
        $conn->begin_transaction();
        $label = $t['coupon']['label'] ?? '';
        $ok = run('INSERT INTO orders (user_id, ship_name, ship_address, ship_city, ship_state, ship_zip, subtotal, shipping, discount, coupon_label, total) VALUES (?,?,?,?,?,?,?,?,?,?,?)', 'isssssdddsd',
            [uid(), $f['name'], $f['address'], $f['city'], $f['state'], $f['zip'], $t['sub'], $t['ship'], $t['off'], $label, $t['total']]) === 1;
        $oid = (int)(row('SELECT LAST_INSERT_ID() id')['id'] ?? 0);
        foreach ($t['items'] as $l) $ok = $ok && run('INSERT INTO order_items (order_id, product_id, name, price, qty, opt, image) VALUES (?,?,?,?,?,?,?)', 'iisdiss', [$oid, (int)$l['p']['ID'], $l['p']['Name'], $l['p']['Price'], $l['qty'], $l['opt'], $l['img']]) === 1;
        // Take the items out of stock. If someone else just bought the last one, nothing is saved.
        foreach ($t['items'] as $l) if (stock($l['p']) !== null) $ok = $ok && run('UPDATE products SET Stock=Stock-? WHERE ID=? AND Stock>=?', 'iii', [$l['qty'], (int)$l['p']['ID'], $l['qty']]) === 1;
        // A coupon can be spent once, even if two tabs try at the same moment.
        if ($ok && $t['coupon']) $ok = run('UPDATE user_coupons SET used_at=?, order_id=? WHERE id=? AND user_id=? AND used_at IS NULL', 'siii', [date('Y-m-d H:i:s'), $oid, (int)$t['coupon']['id'], uid()]) === 1;
        if ($ok && $oid) { $conn->commit(); unset($_SESSION['cart'], $_SESSION['coupon']); go('success.php?id=' . $oid); }
        $conn->rollback(); $err = 'We couldn’t place your order, so nothing was saved. An item may have just sold out. Check your cart and try again.';
    }
}
$title = 'Checkout – Pyne'; $plain = true;
include 'header.php';
?>
<div class="page"><h1>Checkout</h1>
<?php if ($err): ?><p class="flash err" role="alert"><?= e($err) ?></p><?php endif; ?>
<div class="two"><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="expect" value="<?= e($t['total']) ?>">
<h2>Shipping address</h2>
<label>Full name <input name="name" value="<?= e($f['name']) ?>" autocomplete="name" maxlength="120" required></label>
<label>Street address <input name="address" value="<?= e($f['address']) ?>" autocomplete="street-address" maxlength="255" required></label>
<div class="f3"><label>City <input name="city" value="<?= e($f['city']) ?>" autocomplete="address-level2" maxlength="100" required></label><label>State <input name="state" value="<?= e($f['state']) ?>" autocomplete="address-level1" maxlength="50" required></label><label>ZIP code <input name="zip" value="<?= e($f['zip']) ?>" autocomplete="postal-code" inputmode="numeric" maxlength="20" required></label></div>
<p class="flash info"><b>Test checkout.</b> Payments aren’t connected yet, so nothing is charged and nothing ships. Your order is saved as pending.</p>
<button class="btn big" type="submit">Place test order for <?= money($t['total']) ?></button></form>
<aside class="panel"><h2>Your order</h2><ul class="lines mini"><?php foreach ($t['items'] as $l): ?><li><span class="lt"><?= img($l['img']) ?></span><div class="li"><?= e($l['p']['Name']) ?><small><?= e(($l['opt'] ? $l['opt'] . ', ' : '') . 'qty ' . $l['qty']) ?><?= ($x = eta($l['p'])) ? '<br>Arrives ' . e($x) : '' ?></small></div><b class="lp"><?= money($l['line']) ?></b></li><?php endforeach; ?></ul><?= sums($t) ?><a class="lnk" href="cart.php">Edit cart or coupon</a></aside></div></div>
<?php include 'footer.php'; ?>
