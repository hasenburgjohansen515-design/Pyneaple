<?php /* build 4 */
require 'db-connect.php';
require 'parts.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { http_response_code(400); exit('Your session expired. Go back, refresh, and try again.'); }
    cart_post(); go('cart.php');
}
$t = cart_totals(); $title = 'Your cart – Pyne'; $plain = true;
include 'header.php';
?>
<div class="page" id="cartpage"><h1>Your cart</h1>
<?php if (!$t['items']): echo cart_panel(); else: ?>
<div class="two"><div><?= ship_bar($t) . cart_lines($t) ?></div><aside class="panel"><h2>Summary</h2><?= coupon_picker($t) . sums($t) ?><a class="btn big" href="checkout.php">Check out</a></aside></div>
<?php endif; ?></div>
<?php if ($t['items']) { $c = array_values($t['items'])[0]['p']; echo shelf('You might also like', rows('SELECT * FROM products WHERE Category=? AND ID NOT IN (' . implode(',', array_map('intval', array_column(array_column($t['items'], 'p'), 'ID'))) . ') LIMIT 10', 's', [(string)$c['Category']])); } ?>
<?php include 'footer.php'; ?>
