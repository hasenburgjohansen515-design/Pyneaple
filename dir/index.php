<?php /* build 5 */
require 'db-connect.php';
$title = 'Pyne – Shop everything';
$deals = find_products(['sort' => 'deals', 'sale' => '1'], 0, 12);
$recent = array_values(by_ids(array_slice($_SESSION['recent'] ?? [], 0, 10)));
$feed = find_products(['sort' => 'foryou'], 0, 12);
$cps = collectible();
$top = $deals ? max(array_map('discount', $deals)) : 0;
$winter = in_array((int)date('n'), [11, 12], true);
$to = function ($c) { return in_array($c, categories(), true) ? 'category.php?cat=' . urlencode($c) : 'category.php'; };
$slides = [
    ['gift', 'dark', $winter ? 'Gifts worth unwrapping' : 'Finds worth keeping', 'Toys, tech and warm things, from people who hate overpaying.', 'Shop gifts', $winter ? 'index.php#gifts' : 'category.php'],
    ['desk', 'light', $top ? "Up to $top% off your new setup" : 'Build your new setup', 'Keyboards, lamps and speakers that look good switched off, too.', 'Shop electronics', $to('Electronics')],
    ['room', 'light', 'Make the room yours', 'Chairs, lamps and small things that change a whole corner.', 'Shop home', $to('Home')],
];
include 'header.php';
?>
<h1 class="vh">Pyne</h1>
<section class="hero" id="hero" aria-roledescription="carousel" aria-label="Featured">
<?php foreach ($slides as $i => $s): ?>
<div class="slide <?= $s[1] ?> s-<?= $s[0] ?><?= $i ? '' : ' on' ?>"<?= $i ? ' inert' : '' ?>><img <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?> src="assets/img/hero-<?= $s[0] ?>.webp<?= PIC_V ?>" srcset="assets/img/hero-<?= $s[0] ?>-s.webp<?= PIC_V ?> 1000w, assets/img/hero-<?= $s[0] ?>.webp<?= PIC_V ?> 2000w" sizes="(max-width:700px) 180vw, 100vw" alt="" width="2000" height="860">
<div class="cap"><h2><?= e($s[2]) ?></h2><p><?= e($s[3]) ?></p><a class="btn big" href="<?= e($s[5]) ?>"><?= e($s[4]) ?></a></div></div>
<?php endforeach; ?>
<div class="hc"><button type="button" data-h="-1" aria-label="Previous slide"><?= icon('left') ?></button><div class="hd"></div><button type="button" data-h="1" aria-label="Next slide"><?= icon('right') ?></button></div>
</section>

<nav class="scales" aria-label="Shop by category">
<?php foreach (array_slice($cats, 0, 8) as $c): ?><a href="category.php?cat=<?= urlencode($c) ?>"><span><?= img(category_img($c)) ?></span><?= e($c) ?></a><?php endforeach; ?>
</nav>

<?php if ($cps): ?>
<section class="coupons rv"><div class="sh"><div><h2>Coupons to collect</h2><p>Tap to save one to your account. The best one is applied in your cart.</p></div><a class="more" href="coupons.php">Your coupons</a></div>
<div class="tickets"><?php foreach ($cps as $c) echo ticket_html($c) . 'Good for ' . (int)$c['days'] . ' days</small></div><button type="button" class="btn" data-collect="' . (int)$c['id'] . '"' . ($c['have'] ? ' disabled' : '') . '>' . ($c['have'] ? 'Collected' : 'Collect') . '</button></div>'; ?></div></section>
<?php endif; ?>

<?= shelf('Today’s best deals', $deals, 'category.php?sort=deals', 'See all deals') ?>

<section class="gifts rv" id="gifts"><div class="gt"><h2>Gift ideas by budget</h2><p>Start with what you want to spend. We’ll show what fits.</p></div>
<div class="gb"><?php foreach ([15, 25, 40, 75] as $i => $b): $g = row('SELECT * FROM products WHERE Price<=? AND Price>? ORDER BY (Image_URL LIKE \'assets/%\') DESC, Price DESC LIMIT 1', 'dd', [$b, [0, 15, 25, 40][$i]]); if (!$g) continue; ?>
<a href="category.php?gift=1&amp;max=<?= $b ?>"><?= img(main_img($g)) ?><b>Under $<?= $b ?></b></a><?php endforeach; ?></div></section>

<div class="tiles">
<?php foreach (array_slice($cats, 0, 4) as $c): $l = find_products(['cat' => $c, 'sort' => 'foryou'], 0, 4); ?>
<section class="tile rv"><h2><?= e($c) ?></h2><div><?php foreach ($l as $p): ?><a href="product.php?id=<?= (int)$p['ID'] ?>"><span class="im"><?= img(main_img($p), $p['Name']) ?></span><b><?= money($p['Price']) ?></b></a><?php endforeach; ?></div><a class="more" href="category.php?cat=<?= urlencode($c) ?>">Shop <?= e(mb_strtolower($c)) ?></a></section>
<?php endforeach; ?>
</div>

<?php if (setting('drop_on') === '1'): ?>
<section class="dropband rv"><div><h2>A free play, every day</h2><p>Shake a pine cone and a coupon falls out. Keep a streak for seven days and you get an extra play.</p><a class="btn big" href="drop.php" data-open="drop">Play the Daily Drop</a></div><div class="dbc" aria-hidden="true"><img src="assets/img/cone.webp?v=3" alt="" width="600" height="600" loading="lazy"><img src="assets/img/cone.webp?v=3" alt="" width="600" height="600" loading="lazy"><img src="assets/img/cone.webp?v=3" alt="" width="600" height="600" loading="lazy"></div></section>
<?php endif; ?>

<?= shelf('Recently viewed', $recent) ?>

<section class="feed"><div class="sh"><h2><?= recent_categories() ? 'Picked for you' : 'More to explore' ?></h2></div>
<div class="grid" data-feed="sort=foryou" data-from="<?= count($feed) ?>"><?= cards($feed) ?></div><noscript><a class="btn" href="category.php">See everything</a></noscript></section>
<?php include 'footer.php'; ?>
