<?php /* build 7 */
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
$asked = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('do') === 'ask') {
    if (!uid()) go('login.php?next=' . urlencode('product.php?id=' . $id));
    if (csrf_ok() && mb_strlen(post('body')) > 4 && (int)row('SELECT COUNT(*) n FROM questions WHERE user_id=? AND answer IS NULL', 'i', [uid()])['n'] < 10) run('INSERT INTO questions (product_id, user_id, body) VALUES (?,?,?)', 'iis', [$id, uid(), post('body')]);
    go('product.php?id=' . $id . '#questions');
}
$_SESSION['recent'] = array_slice(array_values(array_unique(array_merge([$id], array_map('intval', $_SESSION['recent'] ?? [])))), 0, 14);
$g = gallery($p); $opts = options($p); $off = discount($p); $rate = ratings([$id])[$id] ?? null;
$revs = rows('SELECT r.*, u.username FROM reviews r LEFT JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY (r.photo<>\'\') DESC, r.id DESC LIMIT 30', 'i', [$id]);
[$gwT, $gw] = goes_with($p);
$related = rows('SELECT * FROM products WHERE Category=? AND ID<>? ORDER BY ID DESC LIMIT 12', 'si', [(string)$p['Category'], $id]);
$watch = (int)(row('SELECT COUNT(DISTINCT l.user_id) n FROM list_items i JOIN lists l ON l.id=i.list_id WHERE i.product_id=?', 'i', [$id])['n'] ?? 0);
$sold = (int)(row("SELECT SUM(i.qty) n FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.product_id=? AND o.status IN ('shipped','delivered')", 'i', [$id])['n'] ?? 0);
$sp = specs($p); $box = list_of($p['In_Box'] ?? ''); $feat = list_of($p['Features'] ?? ''); $left = stock($p); $eta = eta($p); $brand = (string)($p['Brand'] ?? ''); $sub = (string)($p['Subcat'] ?? '');
$chart = array_map(function ($l) { return array_map('trim', explode(',', $l)); }, list_of($p['Size_Chart'] ?? ''));
$qa = rows('SELECT * FROM questions WHERE product_id=? AND (answer IS NOT NULL OR user_id=?) ORDER BY answer IS NULL, id DESC LIMIT 20', 'ii', [$id, uid()]);
$alike = similar($p); $days = (int)setting('return_days');
$title = $p['Name'] . ' – Pyne'; $cat = (string)$p['Category']; $desc = mb_substr(trim((string)$p['Description']), 0, 150) ?: null;
include 'header.php';
?>
<nav class="crumbs" aria-label="Breadcrumb"><a href="index.php">Home</a><?php if ($cat !== ''): ?> <span>›</span> <a href="category.php?cat=<?= urlencode($cat) ?>"><?= e($cat) ?></a><?php endif; ?><?php if ($sub !== ''): ?> <span>›</span> <a href="category.php?cat=<?= urlencode($cat) ?>&amp;sub=<?= urlencode($sub) ?>"><?= e($sub) ?></a><?php endif; ?></nav>
<article class="pd box" data-pid="<?= $id ?>">
<div class="gal"><div class="thumbs"><?php foreach ($g as $i => $u): ?><button type="button" data-full="<?= e(big_img($u)) ?>"<?= $i ? '' : ' aria-current="true"' ?> aria-label="Photo <?= $i + 1 ?>"><?= img($u) ?></button><?php endforeach; ?></div>
<button type="button" class="stage" id="stage" aria-label="Open full-size photo"><?= img($g[0], $p['Name'], false, 'data-main fetchpriority="high"') ?><i class="lens"></i></button><p class="sm zt">Hover to zoom, click for full size</p></div>

<div class="pinfo">
<h1><?= e($p['Name']) ?></h1>
<p class="sub2"><?php if ($brand !== ''): ?>Brand: <a href="category.php?brand%5B%5D=<?= urlencode($brand) ?>"><?= e($brand) ?></a><?php endif; ?><?php if (($p['SKU'] ?? '') !== ''): ?><span>Item <?= e($p['SKU']) ?></span><?php endif; ?></p>
<p class="sub2"><?php if ($rate): ?><a class="rate" href="#reviews"><?= stars($rate[0], $rate[1]) ?></a><?php else: ?><a href="#reviews">No reviews yet</a><?php endif; ?><a href="#questions"><?php $an = count(array_filter($qa, function ($x) { return $x['answer'] !== null; })); echo $an ? $an . ' answered question' . ($an === 1 ? '' : 's') : 'Ask a question'; ?></a><?= $sold > 4 ? '<span>' . $sold . ' sold</span>' : '' ?><?= $watch > 2 ? '<span>' . $watch . ' watching</span>' : '' ?></p>
<div class="bigp"><?= price_html($p) ?><?php if ($off): ?><span class="save">You save <?= money($p['Market_Price'] - $p['Price']) ?> (<?= $off ?>%)</span><?php endif; ?></div>
<?= option_html($p, 'buyf') ?><?php if (count($chart) > 1): ?><a class="sm" href="#sizes">Size chart</a><?php endif; ?>
<?php if ($sp): ?><dl class="quicks"><?php foreach (array_slice($sp, 0, 5, true) as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
<?php if ($feat): ?><h2>About this item</h2><ul class="feat"><?php foreach ($feat as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
<?php if ((int)$p['Demo']): ?><p class="demo">Sample listing. The picture, specs and dates are made up to show how the page works.</p><?php endif; ?>
</div>

<aside class="bb" aria-label="Buy this item"><div class="bigp"><?= price_html($p) ?></div>
<p><b><?= e(ship_text((float)$p['Price'])) ?></b><?php if ((float)$p['Price'] < (float)setting('free_ship')): ?><br><span class="sm">Free on orders over <?= money(setting('free_ship')) ?></span><?php endif; ?></p>
<?php if ($eta): ?><p>Arrives <b><?= e($eta) ?></b><?php if (($p['Ships_From'] ?? '') !== ''): ?><br><span class="sm">Ships from <?= e($p['Ships_From']) ?></span><?php endif; ?></p><?php elseif (setting('delivery') !== ''): ?><p class="sm"><?= e(setting('delivery')) ?></p><?php endif; ?>
<p class="stk <?= $left === 0 ? 'no' : ($left !== null && $left <= 5 ? 'low' : 'yes') ?>"><?= $left === 0 ? 'Out of stock' : ($left !== null && $left <= 5 ? 'Only ' . $left . ' left' : 'In stock') ?></p>
<?= buy_open($id, ' id="buyf"') ?><?php if ($left !== 0): ?><?= qty_html($p) ?><button class="btn big" type="submit">Add to cart</button><?php endif; ?></form><?= watch_btn($id) ?>
<dl><div><dt>Condition</dt><dd><?= e($p['Cond'] ?: 'New') ?></dd></div><div><dt>Returns</dt><dd><a href="help.php#returns"><?= $days > 0 ? $days . ' days' : 'Not accepted' ?></a></dd></div><?php if (($p['Warranty'] ?? '') !== ''): ?><div><dt>Warranty</dt><dd><?= e($p['Warranty']) ?></dd></div><?php endif; ?><div><dt>Sold by</dt><dd><?= e(setting('company') ?: 'Pyne') ?></dd></div></dl></aside>
</article>

<nav class="jump" aria-label="On this page"><a href="#details">Details</a><?php if (count($chart) > 1): ?><a href="#sizes">Size chart</a><?php endif; ?><a href="#shipret">Shipping and returns</a><?php if ($alike): ?><a href="#compare">Compare</a><?php endif; ?><a href="#reviews">Reviews</a><a href="#questions">Questions</a></nav>

<section class="box det" id="details"><h2>Product details</h2><div class="d2"><div><p class="dsc"><?= nl2br(e($p['Description'] ?: 'No description yet.')) ?></p>
<?php if ($box): ?><h3>What’s in the box</h3><ul class="feat"><?php foreach ($box as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
<?php if (($p['Safety'] ?? '') !== ''): ?><h3>Safety information</h3><p class="dsc"><?= nl2br(e($p['Safety'])) ?></p><?php endif; ?></div>
<table class="spec"><caption class="vh">Specifications</caption><tbody><?php $all = array_filter(['Brand' => $brand, 'Item number' => $p['SKU'] ?? '', 'Condition' => $p['Cond'] ?: 'New']) + $sp; foreach ($all as $k => $v): ?><tr><th scope="row"><?= e($k) ?></th><td><?= e($v) ?></td></tr><?php endforeach; ?></tbody></table></div></section>

<?php if (count($chart) > 1): ?><section class="box" id="sizes"><h2>Size chart</h2><div class="scr"><table class="tbl"><thead><tr><?php foreach ($chart[0] as $c): ?><th scope="col"><?= e($c) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach (array_slice($chart, 1) as $r): ?><tr><?php foreach ($chart[0] as $i => $_): ?><td><?= e($r[$i] ?? '') ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>

<section class="box" id="shipret"><h2>Shipping and returns</h2><div class="d2"><div><h3>Shipping</h3><ul class="feat"><li><?= money(setting('ship_fee')) ?> per order, free over <?= money(setting('free_ship')) ?></li><?php if ($eta): ?><li>Arrives <?= e($eta) ?> if you order today (<?= (int)$p['Ship_Min'] ?: 1 ?> to <?= (int)$p['Ship_Max'] ?> business days)</li><?php endif; ?><?php if (($p['Ships_From'] ?? '') !== ''): ?><li>Ships from <?= e($p['Ships_From']) ?></li><?php endif; ?><li>Track it from your account once it ships</li></ul></div><div><h3>Returns</h3><ul class="feat"><li><?= $days > 0 ? 'Send it back within ' . $days . ' days of delivery' : 'This store doesn’t accept returns right now' ?></li><?php if (($p['Return_Note'] ?? '') !== ''): ?><li><?= e($p['Return_Note']) ?></li><?php endif; ?><li><a href="help.php#returns">How to return something</a></li></ul></div></div></section>

<?php if (count($gw) === 2): $set = array_merge([$p], $gw); ?>
<section class="box bundle"><h2><?= e($gwT) ?></h2><form method="post" action="cart.php" class="addf" data-bundle><?= csrf_field() ?><input type="hidden" name="action" value="bundle"><div class="bi">
<?php foreach ($set as $i => $b): ?><?= $i ? '<span class="pl">+</span>' : '' ?><div class="b"><label><input type="checkbox" name="ids[]" value="<?= (int)$b['ID'] ?>" data-price="<?= e($b['Price']) ?>" checked aria-label="Include <?= e($b['Name']) ?>"><span class="im"><?= img(main_img($b)) ?></span></label><a href="product.php?id=<?= (int)$b['ID'] ?>"><?= e($b['Name']) ?></a><?= price_html($b) ?></div><?php endforeach; ?>
</div><div class="bt"><p>Total: <b data-sum><?= money(array_sum(array_column($set, 'Price'))) ?></b></p><button class="btn">Add all to cart</button></div></form></section>
<?php endif; ?>

<?php if ($alike): $cols = array_merge([$p], $alike); $cr = ratings(array_column($cols, 'ID')); $keys = []; foreach ($cols as $c) foreach (specs($c) as $k => $_) $keys[$k] = ($keys[$k] ?? 0) + 1; $keys = array_slice(array_keys(array_filter($keys, function ($n) { return $n > 1; })), 0, 7); ?>
<section class="box" id="compare"><h2>Compare with similar items</h2><div class="scr"><table class="cmp"><thead><tr><td></td><?php foreach ($cols as $i => $c): ?><th scope="col"><a href="product.php?id=<?= (int)$c['ID'] ?>"><span class="im"><?= img(main_img($c)) ?></span><?= e($c['Name']) ?></a><?= $i ? '' : '<small>This item</small>' ?></th><?php endforeach; ?></tr></thead><tbody>
<tr><th scope="row">Price</th><?php foreach ($cols as $c): ?><td><?= price_html($c) ?></td><?php endforeach; ?></tr>
<tr><th scope="row">Rating</th><?php foreach ($cols as $c): ?><td><?= isset($cr[$c['ID']]) ? stars($cr[$c['ID']][0], $cr[$c['ID']][1]) : 'No reviews yet' ?></td><?php endforeach; ?></tr>
<tr><th scope="row">Arrives</th><?php foreach ($cols as $c): ?><td><?= e(eta($c) ?: '–') ?></td><?php endforeach; ?></tr>
<?php foreach ($keys as $k): ?><tr><th scope="row"><?= e($k) ?></th><?php foreach ($cols as $c): ?><td><?= e(specs($c)[$k] ?? '–') ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div></section>
<?php endif; ?>

<section class="revs box" id="reviews"><h2>Customer reviews</h2>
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
<section class="box qas" id="questions"><h2>Questions and answers</h2>
<?php foreach ($qa as $x): ?><div class="qa"><p><b>Q:</b> <?= e($x['body']) ?></p><?php if ($x['answer'] !== null): ?><p><b>A:</b> <?= nl2br(e($x['answer'])) ?></p><?php else: ?><p class="sm">Only you can see this until we answer it.</p><?php endif; ?></div><?php endforeach; ?><?php if (!$qa): ?><p class="hint">No questions yet.</p><?php endif; ?>
<?php if (uid()): ?><form method="post" class="ask"><?= csrf_field() ?><input type="hidden" name="do" value="ask"><label><span class="vh">Your question</span><input name="body" maxlength="500" minlength="5" placeholder="Ask about size, fit, what’s included…" required></label><button class="btn line">Ask</button></form><?php else: ?><p class="sm"><a href="login.php?next=<?= urlencode('product.php?id=' . $id) ?>">Sign in</a> to ask a question.</p><?php endif; ?></section>
<?= shelf('More in ' . $cat, $related, 'category.php?cat=' . urlencode($cat)) ?>
<div class="stick" id="stick"><span class="im"><?= img($g[0]) ?></span><div><b><?= e($p['Name']) ?></b><?= price_html($p) ?></div><?php if ($left !== 0): ?><button type="button" class="btn" data-buy>Add to cart</button><?php endif; ?></div>
<dialog class="light" id="d-light" aria-label="Photo"><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button><button type="button" class="ln l" data-l="-1" aria-label="Previous photo"><?= icon('left') ?></button><div class="lz"><img alt="" id="limg"></div><button type="button" class="ln r" data-l="1" aria-label="Next photo"><?= icon('right') ?></button></dialog>
<?php include 'footer.php'; ?>
