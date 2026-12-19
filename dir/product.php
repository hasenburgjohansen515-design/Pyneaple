<?php
require 'db-connect.php';
$id = (int)($_GET['id'] ?? 0);
$p = rows('SELECT * FROM products WHERE ID=?', 'i', [$id])[0] ?? null;
if (!$p) { http_response_code(404); $title = 'Not found – Pyne'; include 'header.php'; echo '<section class="sec"><h2>We couldn\'t find that product</h2><p class="empty">It may have been removed. <a href="category.php"><u>Browse all products</u></a>.</p></section>'; include 'footer.php'; exit; }
$_SESSION['recent'] = array_slice(array_unique(array_merge([$id], $_SESSION['recent'] ?? [])), 0, 12);
$related = rows('SELECT * FROM products WHERE Category=? AND ID<>? ORDER BY ID DESC LIMIT 8', 'si', [(string)$p['Category'], $id]);
$title = $p['Name'] . ' – Pyne';
include 'header.php';
?>
<section class="sec pd">
<div class="pimg"><?= thumb($p) ?></div>
<div>
<p class="st"><a href="category.php?cat=<?= urlencode((string)$p['Category']) ?>"><u><?= e($p['Category']) ?></u></a></p>
<h1><?= e($p['Name']) ?></h1>
<?= price_html($p) ?>
<?php if (discount($p)): ?><p class="st">You save <?= money($p['Market_Price'] - $p['Price']) ?> (<?= discount($p) ?>% off)</p><?php endif; ?>
<p class="desc"><?= nl2br(e($p['Description'] ?: 'No description yet.')) ?></p>
<?= add_form($id, 'Add to cart', true) ?>
<p class="st">Free shipping on orders $25+.</p>
</div>
</section>
<?php if ($related): ?>
<section class="sec"><div class="sh"><h2>More in <?= e($p['Category']) ?></h2></div>
<button class="sa l" aria-label="Scroll left">‹</button><button class="sa r" aria-label="Scroll right">›</button>
<div class="row"><?php foreach ($related as $r) echo card($r); ?></div></section>
<?php endif; ?>
<?php include 'footer.php'; ?>
