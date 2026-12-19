<?php
require 'db-connect.php';
$q = trim($_GET['q'] ?? ''); $cat = trim($_GET['cat'] ?? ''); $sort = $_GET['sort'] ?? 'new';
$where = []; $types = ''; $args = [];
if ($q !== '') { $where[] = '(Name LIKE ? OR Description LIKE ? OR Category LIKE ?)'; $l = '%' . $q . '%'; $types .= 'sss'; array_push($args, $l, $l, $l); }
if ($cat !== '') { $where[] = 'Category = ?'; $types .= 's'; $args[] = $cat; }
if ($sort === 'deals') $where[] = 'Market_Price > Price';
$order = ['low' => 'Price ASC', 'high' => 'Price DESC', 'deals' => '(1 - Price / Market_Price) DESC'][$sort] ?? 'ID DESC';
$items = rows('SELECT * FROM products' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY $order LIMIT 60", $types, $args);
$heading = $q !== '' ? 'Results for “' . $q . '”' : ($sort === 'deals' ? 'Deals' : ($cat !== '' ? $cat : 'All products'));
$title = $heading . ' – Pyne';
include 'header.php';
$base = ['q' => $q, 'cat' => $cat];
?>
<section class="sec">
<div class="sh"><h2><?= e($heading) ?></h2><span class="st"><?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?></span>
<form method="get" class="sortf"><input type="hidden" name="q" value="<?= e($q) ?>"><input type="hidden" name="cat" value="<?= e($cat) ?>">
<label>Sort <select name="sort" onchange="this.form.submit()">
<?php foreach (['new' => 'Newest', 'deals' => 'Biggest discount', 'low' => 'Price: low to high', 'high' => 'Price: high to low'] as $k => $v): ?>
<option value="<?= $k ?>" <?= $k === $sort ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
</select></label><noscript><button>Apply</button></noscript></form></div>
<?php if ($items): ?><div class="grid"><?php foreach ($items as $p) echo card($p); ?></div>
<?php else: ?><p class="empty">Nothing matched. Try a shorter search or <a href="category.php"><u>browse all products</u></a>.</p><?php endif; ?>
</section>
<?php include 'footer.php'; ?>
