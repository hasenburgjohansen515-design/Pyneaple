<?php /* build 5 */
require 'db-connect.php';
$id = (int)($_GET['id'] ?? 0);
$p = row('SELECT * FROM products WHERE ID=?', 'i', [$id]);
if (!$p) { http_response_code(404); $title = 'Not found – Pyne'; include 'header.php'; echo '<div class="empty page"><img src="assets/img/parcel-s.webp" alt="" width="180" height="180"><h1>We couldn’t find that product</h1><p>It may have been removed.</p><a class="btn" href="category.php">See everything</a></div>'; include 'footer.php'; exit; }

// You can review something once an order with it has shipped.
$got = uid() ? row("SELECT i.opt FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.user_id=? AND i.product_id=? AND o.status IN ('shipped','delivered') LIMIT 1", 'ii', [uid(), $id]) : null;
$mine = uid() ? row('SELECT * FROM reviews WHERE product_id=? AND user_id=?', 'ii', [$id, uid()]) : null;
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('do') === 'review') {
    $r = (int)($_POST['rating'] ?? 0); $body = post('body', 2000);
    if (!csrf_ok()) $err = 'Your session expired. Try again.';
    elseif (!$got || $mine) $err = 'You can review a product once, after it ships.';
    elseif ($r < 1 || $r > 5) $err = 'Pick a star rating.';
    else {
        $ph = '';
        if (($_FILES['photo']['error'] ?? 4) !== 4 && !($ph = save_photo($_FILES['photo']))) $err = 'That photo didn’t work. Use a JPG, PNG or WebP under 8 MB.';
        if (!$err) { run('INSERT INTO reviews (product_id,user_id,rating,title,body,photo,bought) VALUES (?,?,?,?,?,?,?)', 'iiissss', [$id, uid(), $r, post('title', 120), $body, $ph, $got['opt']]); go('product.php?id=' . $id . '#reviews'); }
    }
}
$_SESSION['recent'] = array_slice(array_values(array_unique(array_merge([$id], array_map('intval', $_SESSION['recent'] ?? [])))), 0, 14);
$g = gallery($p); $opts = options($p); $off = discount($p); $rate = ratings([$id])[$id] ?? null;
$revs = rows('SELECT r.*, u.username FROM reviews r LEFT JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY (r.photo<>\'\') DESC, r.id DESC LIMIT 30', 'i', [$id]);
[$gwT, $gw] = goes_with($p);
$related = rows('SELECT * FROM products WHERE Category=? AND ID<>? ORDER BY ID DESC LIMIT 12', 'si', [(string)$p['Category'], $id]);
$watch = (int)(row('SELECT COUNT(DISTINCT l.user_id) n FROM list_items i JOIN lists l ON l.id=i.list_id WHERE i.product_id=?', 'i', [$id])['n'] ?? 0);
$sold = (int)(row("SELECT SUM(i.qty) n FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.product_id=? AND o.status IN ('shipped','delivered')", 'i', [$id])['n'] ?? 0);
$ship = (float)$p['Price'] >= (float)setting('free_ship');
$title = $p['Name'] . ' – Pyne'; $cat = (string)$p['Category']; $desc = mb_substr(trim((string)$p['Description']), 0, 150) ?: null;
include 'header.php';
?>
<nav class="crumbs" aria-label="Breadcrumb"><a href="index.php">Home</a><?php if ($cat !== ''): ?> <span>/</span> <a href="category.php?cat=<?= urlencode($cat) ?>"><?= e($cat) ?></a><?php endif; ?></nav>
<article class="pd" data-pid="<?= $id ?>">
<div class="gal"><div class="thumbs"><?php foreach ($g as $i => $u): ?><button type="button" data-full="<?= e(big_img($u)) ?>"<?= $i ? '' : ' aria-current="true"' ?> aria-label="Photo <?= $i + 1 ?>"><?= img($u) ?></button><?php endforeach; ?></div>
<button type="button" class="stage" id="stage" aria-label="Open full-size photo"><?= img($g[0], $p['Name'], false, 'data-main fetchpriority="high"') ?><i class="lens"></i><span class="zh"><?= icon('zoom') ?></span><?= $off ? '<span class="off">' . $off . '% off</span>' : '' ?></button></div>
<div class="pinfo">
<h1><?= e($p['Name']) ?></h1>
<?php if ($rate): ?><a class="rate" href="#reviews"><?= stars($rate[0], $rate[1]) ?></a><?php endif; ?>
<div class="bigp"><?= price_html($p) ?><?php if ($off): ?><span class="save">Save <?= money($p['Market_Price'] - $p['Price']) ?></span><?php endif; ?></div>
<?php if ($sold > 4 || $watch > 2): ?><p class="soc"><?= $sold > 4 ? $sold . ' sold' : '' ?><?= $sold > 4 && $watch > 2 ? ', ' : '' ?><?= $watch > 2 ? $watch . ' people watching' : '' ?></p><?php endif; ?>
<?= buy_box($p) ?>
<dl class="facts">
<div><dt><?= icon('box') ?>Condition</dt><dd><?= e($p['Cond'] ?: 'New') ?></dd></div>
<div><dt><?= icon('truck') ?>Shipping</dt><dd><?= $ship ? 'Free' : money(setting('ship_fee')) . ', or free over ' . money(setting('free_ship')) ?><small><?= e(setting('delivery')) ?></small></dd></div>
<div><dt><?= icon('return') ?>Returns</dt><dd><?= (int)setting('return_days') > 0 ? 'Within ' . (int)setting('return_days') . ' days' : 'Not accepted' ?><small><a href="help.php#returns">How returns work</a></small></dd></div>
</dl>
<?php if ((int)$p['Demo']): ?><p class="demo">This is a sample listing with a computer-generated picture. It isn’t a real product yet.</p><?php endif; ?>
<section class="desc"><h2>About this item</h2><p><?= nl2br(e($p['Description'] ?: 'No description yet.')) ?></p></section>
</div></article>

<?php if (count($gw) === 2): $set = array_merge([$p], $gw); ?>
<section class="bundle rv"><h2><?= e($gwT) ?></h2><form method="post" action="cart.php" class="addf" data-bundle><?= csrf_field() ?><input type="hidden" name="action" value="bundle"><div class="bi">
<?php foreach ($set as $i => $b): ?><?= $i ? '<span class="pl">+</span>' : '' ?><div class="b"><label><input type="checkbox" name="ids[]" value="<?= (int)$b['ID'] ?>" data-price="<?= e($b['Price']) ?>" checked aria-label="Include <?= e($b['Name']) ?>"><span class="im"><?= img(main_img($b)) ?></span></label><a href="product.php?id=<?= (int)$b['ID'] ?>"><?= e($b['Name']) ?></a><?= price_html($b) ?></div><?php endforeach; ?>
</div><div class="bt"><p>Total <b data-sum><?= money(array_sum(array_column($set, 'Price'))) ?></b></p><button class="btn big">Add all to cart</button></div></form></section>
<?php endif; ?>

<section class="revs rv" id="reviews"><h2>Reviews</h2>
<?php if ($rate): $cnt = []; foreach (rows('SELECT rating, COUNT(*) n FROM reviews WHERE product_id=? GROUP BY rating', 'i', [$id]) as $r) $cnt[$r['rating']] = $r['n']; ?>
<div class="rsum"><div><b><?= number_format($rate[0], 1) ?></b><?= stars($rate[0]) ?><span><?= $rate[1] ?> review<?= $rate[1] === 1 ? '' : 's' ?></span></div><ul><?php for ($s = 5; $s; $s--): $n = (int)($cnt[$s] ?? 0); ?><li><span><?= $s ?> star</span><i style="--w:<?= round($n / $rate[1] * 100) ?>%"></i><span><?= $n ?></span></li><?php endfor; ?></ul></div>
<?php else: ?><p class="hint">No reviews yet. Reviews come only from people who bought this and had it shipped.</p><?php endif; ?>
<?php if ($ph = array_values(array_filter(array_column($revs, 'photo')))): ?><div class="rph" aria-label="Photos from buyers"><?php foreach (array_slice($ph, 0, 10) as $u): ?><button type="button" data-zoom="<?= e($u) ?>" aria-label="Open buyer photo"><?= img($u) ?></button><?php endforeach; ?></div><?php endif; ?>
<?php foreach ($revs as $r): ?><article class="rev"><header><?= stars($r['rating']) ?><b><?= e($r['title'] ?: 'No title') ?></b></header><p class="by"><?= e($r['username'] ?? 'Former member') ?>, <?= date('F j, Y', strtotime($r['created_at'])) ?><?= $r['bought'] ? '. Bought ' . e($r['bought']) : '' ?></p><p><?= nl2br(e($r['body'])) ?></p><?php if ($r['photo']): ?><button type="button" class="rp" data-zoom="<?= e($r['photo']) ?>" aria-label="Open photo"><?= img($r['photo']) ?></button><?php endif; ?></article><?php endforeach; ?>
<?php if ($got && !$mine): ?><form method="post" enctype="multipart/form-data" class="form rform" id="write"><h3>Write a review</h3><?php if ($err): ?><p class="flash err" role="alert"><?= e($err) ?></p><?php endif; ?><?= csrf_field() ?><input type="hidden" name="do" value="review">
<fieldset class="rs"><legend>Your rating</legend><div><?php for ($s = 5; $s; $s--): ?><input type="radio" name="rating" id="s<?= $s ?>" value="<?= $s ?>" required><label for="s<?= $s ?>" title="<?= $s ?> stars"><span class="vh"><?= $s ?> stars</span></label><?php endfor; ?></div></fieldset>
<label>Title <input name="title" maxlength="120"></label><label>What should others know? <textarea name="body" rows="4" maxlength="2000" required></textarea></label><label>Add a photo <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><button class="btn">Post review</button></form>
<?php elseif ($err): ?><p class="flash err" role="alert"><?= e($err) ?></p><?php endif; ?>
</section>
<?= shelf('More in ' . $cat, $related, 'category.php?cat=' . urlencode($cat)) ?>
<div class="stick" id="stick"><span class="im"><?= img($g[0]) ?></span><div><b><?= e($p['Name']) ?></b><?= price_html($p) ?></div><button type="button" class="btn big" data-buy>Add to cart</button></div>
<dialog class="light" id="d-light" aria-label="Photo"><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button><button type="button" class="ln l" data-l="-1" aria-label="Previous photo"><?= icon('left') ?></button><div class="lz"><img alt="" id="limg"></div><button type="button" class="ln r" data-l="1" aria-label="Next photo"><?= icon('right') ?></button></dialog>
<?php include 'footer.php'; ?>
