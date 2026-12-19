<?php /* build 7 */
require 'db-connect.php';
$title = 'Pyne: electronics, home, toys, clothing and more';
$cats = categories();
$deals = find_products(['sort' => 'deals', 'sale' => '1', 'stock' => '1'], 0, 14);
$recent = array_values(by_ids(array_slice($_SESSION['recent'] ?? [], 0, 10)));
$new = find_products(['sort' => 'new'], 0, 6);
$cheap = find_products(['sort' => 'high', 'max' => 20, 'stock' => '1'], 0, 14);
$feed = find_products(['sort' => 'foryou'], 0, 18);
$cps = collectible(); $top = $deals ? max(array_map('discount', $deals)) : 0;
// Banners are built from your own products, so they change as your catalog does.
$ban = [];
if (count($deals) >= 3) $ban[] = ['green', "Up to $top% off", 'Deals on ' . implode(', ', array_map('mb_strtolower', array_slice(array_values(array_unique(array_filter(array_column($deals, 'Category')))), 0, 3))), 'category.php?sort=deals', 'Shop deals', array_slice($deals, 0, 3)];
foreach (array_slice($cats, 0, 3) as $i => $c) {
    $l = find_products(['cat' => $c, 'sort' => 'foryou', 'stock' => '1'], 0, 3); if (count($l) < 3) continue;
    $ban[] = [['orange', 'grey', 'green'][$i], $c . ' from ' . money(min(array_column(find_products(['cat' => $c, 'sort' => 'low'], 0, 1), 'Price'))), implode(', ', array_slice(array_keys(subcats($c)), 0, 3)), 'category.php?cat=' . urlencode($c), 'Shop ' . mb_strtolower($c), $l];
    if (count($ban) === 3) break;
}
// A new store with no categories or sales yet still gets a banner.
if (!$ban && $new) $ban[] = ['green', 'Just added', 'The newest items in the store', 'category.php', 'See everything', array_slice($new, 0, 3)];
function quad($title, $items, $link, $text) {
    if (!$items) return '';
    $h = '<section class="box quad"><h2>' . e($title) . '</h2><div>';
    foreach ($items as $p) $h .= '<a href="product.php?id=' . (int)$p['ID'] . '"><span class="im">' . img(main_img($p), $p['Name']) . '</span><span class="qn">' . e($p['Name']) . '</span><b>' . money($p['Price']) . '</b></a>';
    return $h . '</div><a class="more" href="' . e($link) . '">' . e($text) . '</a></section>';
}
include 'header.php';
?>
<h1 class="vh">Pyne</h1>
<div class="top3<?= $cats ? '' : ' nocat' ?><?= $ban ? '' : ' noban' ?>">
<?php if ($cats): ?><nav class="box side-c" aria-label="Categories"><h2>Categories</h2><?php foreach (array_slice($cats, 0, 9) as $c): ?><a href="category.php?cat=<?= urlencode($c) ?>"><?= e($c) ?></a><?php endforeach; ?><a href="category.php">Everything</a></nav><?php endif; ?>
<?php if ($ban): ?><section class="hero" id="hero" aria-roledescription="carousel" aria-label="Featured">
<?php foreach ($ban as $i => $b): ?><div class="slide <?= $b[0] ?><?= $i ? '' : ' on' ?>"<?= $i ? ' inert' : '' ?>><div class="cap"><h2><?= e($b[1]) ?></h2><p><?= e($b[2]) ?></p><a class="btn" href="<?= e($b[3]) ?>"><?= e($b[4]) ?></a></div>
<div class="bp"><?php foreach ($b[5] as $p): ?><a href="product.php?id=<?= (int)$p['ID'] ?>"><?= img(main_img($p), $p['Name'], true, $i ? '' : 'fetchpriority="high"') ?><b><?= money($p['Price']) ?></b></a><?php endforeach; ?></div></div><?php endforeach; ?>
<?php if (count($ban) > 1): ?><div class="hc"><button type="button" data-h="-1" aria-label="Previous"><?= icon('left') ?></button><span class="hd"></span><button type="button" data-h="1" aria-label="Next"><?= icon('right') ?></button></div><?php endif; ?></section><?php endif; ?>
<div class="rail">
<section class="box"><?php if (uid()): $lo = row('SELECT id, status FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 1', 'i', [uid()]); ?><h2>Hi, <?= e($_SESSION['username']) ?></h2><p><?= $lo ? 'Order #' . (int)$lo['id'] . ' is ' . e($lo['status']) . '.' : 'You haven’t ordered yet.' ?></p><a class="btn line" href="account.php">Your orders</a><?php else: ?><h2>Your account</h2><p>Track orders, save items and use coupons.</p><a class="btn" href="login.php">Sign in</a><p class="sm">New here? <a href="register.php">Create an account</a></p><?php endif; ?></section>
<?php if (setting('drop_on') === '1'): ?><section class="box dd"><div><h2>Daily Drop</h2><p>One free play a day for a store coupon.</p><a href="drop.php" data-open="drop">Play now</a></div><img src="assets/img/cone-s.webp?v=4" alt="" width="64" height="64"></section><?php endif; ?>
</div></div>

<?php if ($cps): ?><section class="box cprow"><h2>Coupons</h2><?php foreach (array_slice($cps, 0, 3) as $c): ?><div><span><b><?= e($c['label']) ?></b><small>Good for <?= (int)$c['days'] ?> days</small></span><button type="button" class="btn line" data-collect="<?= (int)$c['id'] ?>"<?= $c['have'] ? ' disabled' : '' ?>><?= $c['have'] ? 'Collected' : 'Collect' ?></button></div><?php endforeach; ?></section><?php endif; ?>

<?= shelf('Today’s deals', $deals, 'category.php?sort=deals', 'See all deals') ?>

<div class="quads"><?php foreach (array_slice($cats, 0, 4) as $c) echo quad($c, find_products(['cat' => $c, 'sort' => 'foryou'], 0, 4), 'category.php?cat=' . urlencode($c), 'See all ' . mb_strtolower($c)); ?></div>

<div class="split">
<section class="box newl2"><h2>Just added</h2><ol><?php foreach ($new as $p): ?><li><a href="product.php?id=<?= (int)$p['ID'] ?>"><?= img(main_img($p)) ?><span><?= e($p['Name']) ?><small><?= e($p['Subcat'] ?: $p['Category']) ?></small></span><b><?= money($p['Price']) ?></b></a></li><?php endforeach; ?></ol><a class="more" href="category.php">See all new items</a></section>
<?= count($cheap) > 3 ? shelf('$20 and under', $cheap, 'category.php?max=20&sort=high') : shelf('Featured', array_slice($feed, 0, 12), 'category.php') ?>
</div>

<?= shelf('Recently viewed', $recent) ?>

<section class="box bud" id="gifts"><h2>Shop by price</h2><?php foreach ([['Under $10', 'max=10'], ['$10 to $20', 'min=10&max=20'], ['$20 to $35', 'min=20&max=35'], ['$35 to $75', 'min=35&max=75'], ['Over $75', 'min=75']] as $b): ?><a href="category.php?<?= e($b[1]) ?>"><?= $b[0] ?></a><?php endforeach; ?></section>

<section class="box feed"><div class="sh"><h2><?= recent_categories() ? 'Based on what you’ve viewed' : 'More items' ?></h2><a class="more" href="category.php">Browse everything</a></div>
<div class="grid" data-feed="sort=foryou" data-from="<?= count($feed) ?>"><?= cards($feed) ?></div></section>
<?php include 'footer.php'; ?>
