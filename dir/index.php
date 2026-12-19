<?php
require 'db-connect.php';
$title = 'Pyne – Shop everything';
$cats = categories();
$deals = rows("SELECT * FROM products WHERE Market_Price > Price ORDER BY (1 - Price / Market_Price) DESC LIMIT 12");
$all = rows("SELECT * FROM products ORDER BY ID DESC LIMIT 24");
$recent = [];
if (!empty($_SESSION['recent'])) {
    $ids = array_slice($_SESSION['recent'], 0, 8);
    $by = [];
    foreach (rows('SELECT * FROM products WHERE ID IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', str_repeat('i', count($ids)), $ids) as $r) $by[$r['ID']] = $r;
    foreach ($ids as $i) if (isset($by[$i])) $recent[] = $by[$i];
}
$maxOff = $deals ? max(array_map('discount', $deals)) : 0;
$slides = [
    ['New arrivals, fresh finds', 'Browse everything we just added.', 'See what\'s new', 'category.php', '🎁', '#0f4c45,#1f8a70'],
    [$maxOff ? "Top deals, up to $maxOff% off" : 'Top deals', 'Our biggest price drops right now.', 'Shop deals', 'category.php?sort=deals', '🏷️', '#b23a00,#ff8a1f'],
    [($cats[0] ?? 'Everything') . ', all in one place', 'Compare, pick, and check out in minutes.', 'Shop ' . ($cats[0] ?? 'now'), 'category.php' . ($cats ? '?cat=' . urlencode($cats[0]) : ''), '🛍️', '#4b2a7b,#a05bd6'],
    ['Free shipping on orders $25+', 'Create an account and check out faster.', 'Join Pyne', 'register.php', '📦', '#12304f,#2f80c9'],
];
include 'header.php';
?>
<section class="hero">
<aside class="side" aria-label="Categories">
<?php foreach (array_slice($cats, 0, 10) as $c): ?><a href="category.php?cat=<?= urlencode($c) ?>"><?= e($c) ?></a><?php endforeach; ?>
</aside>
<div class="car" id="car">
<?php foreach ($slides as $i => $s): ?>
<div class="slide <?= $i ? '' : 'on' ?>" style="background:linear-gradient(120deg,<?= $s[5] ?>)"><div><h2><?= e($s[0]) ?></h2><p><?= e($s[1]) ?></p><a class="btn" href="<?= e($s[3]) ?>"><?= e($s[2]) ?></a></div><div class="em"><?= $s[4] ?></div></div>
<?php endforeach; ?>
<button class="arr l" aria-label="Previous slide">‹</button><button class="arr r" aria-label="Next slide">›</button>
<div class="dots"></div>
</div>
<div class="mini">
<div class="box">
<?php if (!empty($_SESSION['uid'])): ?>
<h3>Hi, <?= e($_SESSION['username']) ?></h3><a class="btn" href="cart.php" style="display:block;text-align:center">View your cart</a>
<?php else: ?>
<h3>Sign in for faster checkout</h3><a class="btn" href="login.php" style="display:block;text-align:center">Sign in / Register</a>
<?php endif; ?>
</div>
<div class="box"><h3>Shop by category</h3><div class="g">
<?php foreach (array_slice($cats, 0, 4) as $c): ?><a href="category.php?cat=<?= urlencode($c) ?>"><span><?= emoji_for($c) ?></span><?= e($c) ?></a><?php endforeach; ?>
</div></div>
</div>
</section>

<?php if (!$all): ?>
<section class="sec"><div class="sh"><h2>No products yet</h2></div><p>Add products from the <a href="admin.php"><u>admin page</u></a>, or import your products.json there.</p></section>
<?php else: ?>

<?php if ($deals): ?>
<section class="sec"><div class="sh"><h2><span class="bolt">⚡</span> Top deals</h2><a href="category.php?sort=deals">See all</a></div>
<button class="sa l" aria-label="Scroll left">‹</button><button class="sa r" aria-label="Scroll right">›</button>
<div class="row"><?php foreach ($deals as $p) echo card($p); ?></div></section>
<?php endif; ?>

<div class="tiles">
<?php foreach (array_slice($cats, 0, 4) as $c): ?>
<div class="tile"><h3><?= e($c) ?></h3><div class="g">
<?php foreach (rows('SELECT * FROM products WHERE Category=? ORDER BY ID DESC LIMIT 4', 's', [$c]) as $p): ?>
<a href="product.php?id=<?= (int)$p['ID'] ?>" title="<?= e($p['Name']) ?>"><?= thumb($p) ?></a>
<?php endforeach; ?></div>
<a class="lk" href="category.php?cat=<?= urlencode($c) ?>">Shop <?= e($c) ?></a></div>
<?php endforeach; ?>
</div>

<?php if ($recent): ?>
<section class="sec"><div class="sh"><h2>Recently viewed</h2></div>
<button class="sa l" aria-label="Scroll left">‹</button><button class="sa r" aria-label="Scroll right">›</button>
<div class="row"><?php foreach ($recent as $p) echo card($p); ?></div></section>
<?php endif; ?>

<section class="sec"><div class="sh"><h2>Picked for you</h2><a href="category.php">See all</a></div>
<div class="grid"><?php foreach ($all as $p) echo card($p); ?></div></section>
<?php endif; ?>
<?php include 'footer.php'; ?>
