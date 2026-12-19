<?php /* build 6 */
require 'db-connect.php';
$f = filters_from_get(); $q = $f['q']; $cat = $f['cat'];
$total = find_products($f, 0, 1, true); $items = find_products($f, 0, 30); $fc = facets($f); $list = get('view') === 'list';
$heading = $q !== '' ? 'Results for “' . $q . '”' : ($f['sub'] !== '' ? $f['sub'] : ($cat !== '' ? $cat : ($f['sort'] === 'deals' ? 'Deals' : 'All items')));
$title = $heading . ' – Pyne';
$qs = http_build_query(clean($f));
function link_with($f, $ch) { global $list; return 'category.php?' . e(http_build_query(clean(array_merge($f, $list ? ['view' => 'list'] : [], $ch)))); }
function checks($name, $vals, $on, $hex = []) {
    $h = ''; $i = 0; foreach ($on as $v) if (!isset($vals[$v])) $vals = [$v => 0] + $vals;
    foreach ($vals as $v => $n) { $v = (string)$v; if ($i++ === 8) $h .= '<details class="morec"><summary>Show more</summary>'; $h .= '<label class="ck"><input type="checkbox" name="' . $name . '[]" value="' . e($v) . '"' . (in_array($v, $on, true) ? ' checked' : '') . '> ' . (isset($hex[$v]) ? '<i class="sw" style="--c:' . e(hex($hex[$v])) . '"></i>' : '') . '<span>' . e($v) . '</span><small>' . $n . '</small></label>'; }
    return $h . ($i > 8 ? '</details>' : '');
}
// Removable chips for whatever is switched on.
$chips = [];
foreach (['brand', 'color', 'size', 'cond'] as $k) foreach ($f[$k] as $v) $chips[] = [$v, [$k => array_values(array_diff($f[$k], [$v]))]];
if ($f['min'] || $f['max']) $chips[] = [$f['min'] && $f['max'] ? money($f['min']) . ' to ' . money($f['max']) : ($f['max'] ? 'Up to ' . money($f['max']) : money($f['min']) . ' and up'), ['min' => 0, 'max' => 0]];
if ($f['rating']) $chips[] = [$f['rating'] . ' stars and up', ['rating' => 0]];
if ($f['stock']) $chips[] = ['In stock', ['stock' => '']];
if ($f['sale'] && $f['sort'] !== 'deals') $chips[] = ['On sale', ['sale' => '']];
include 'header.php';
?>
<nav class="crumbs" aria-label="Breadcrumb"><a href="index.php">Home</a><?php if ($cat !== ''): ?> <span>›</span> <a href="category.php?cat=<?= urlencode($cat) ?>"><?= e($cat) ?></a><?php endif; ?><?php if ($f['sub'] !== ''): ?> <span>›</span> <?= e($f['sub']) ?><?php endif; ?></nav>
<div class="listing">
<aside class="filt box"><details open id="filt"><summary>Filters<?= $chips ? ' (' . count($chips) . ')' : '' ?></summary><form method="get" data-auto>
<?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?><input type="hidden" name="sort" value="<?= e($f['sort']) ?>"><?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?><?php if ($f['sub'] !== ''): ?><input type="hidden" name="sub" value="<?= e($f['sub']) ?>"><?php endif; ?><?php if ($list): ?><input type="hidden" name="view" value="list"><?php endif; ?>
<div class="fg"><h2>Category</h2><?php if ($cat === ''): foreach (categories() as $c): ?><a href="<?= link_with(['q' => $q], ['cat' => $c]) ?>"><?= e($c) ?></a><?php endforeach; else: ?><a href="<?= link_with(['q' => $q], []) ?>">‹ All categories</a><b><?= e($cat) ?></b><?php foreach ($fc['sub'] as $sb => $n): ?><a class="in" href="<?= link_with(['q' => $q, 'cat' => $cat], ['sub' => $sb === $f['sub'] ? '' : $sb]) ?>"<?= $sb === $f['sub'] ? ' aria-current="true"' : '' ?>><?= e($sb) ?> <small><?= $n ?></small></a><?php endforeach; endif; ?></div>
<fieldset><legend>Price</legend><div class="pr2"><label><span class="vh">Lowest price</span><input type="number" name="min" min="0" value="<?= $f['min'] ?: '' ?>" placeholder="Min"></label><label><span class="vh">Highest price</span><input type="number" name="max" min="0" value="<?= $f['max'] ?: '' ?>" placeholder="Max"></label></div></fieldset>
<fieldset><legend>Availability</legend><label class="ck"><input type="checkbox" name="stock" value="1"<?= $f['stock'] ? ' checked' : '' ?>> <span>In stock</span></label><label class="ck"><input type="checkbox" name="sale" value="1"<?= $f['sale'] ? ' checked' : '' ?>> <span>On sale</span></label></fieldset>
<?php foreach (['brand' => 'Brand', 'color' => 'Color', 'size' => 'Size', 'cond' => 'Condition'] as $k => $lb): if (count($fc[$k]) > 1 || $f[$k]): ?><fieldset><legend><?= $lb ?></legend><?= checks($k, $fc[$k], $f[$k], $k === 'color' ? $fc['hex'] : []) ?></fieldset><?php endif; endforeach; ?>
<fieldset><legend>Customer rating</legend><?php foreach ([4, 3] as $r): ?><label class="ck"><input type="radio" name="rating" value="<?= $r ?>"<?= $f['rating'] === $r ? ' checked' : '' ?>> <?= stars($r) ?> <span>and up</span></label><?php endforeach; ?></fieldset>
<button class="btn line">Show results</button></form></details></aside>
<div class="lmain box">
<div class="lhead"><div><h1><?= e($heading) ?></h1><p><?= $total ?> item<?= $total === 1 ? '' : 's' ?></p></div>
<form method="get" class="sortf" data-auto><?php foreach (clean(array_diff_key($f, ['sort' => 1])) as $k => $v) if (is_array($v)) foreach ($v as $x) echo '<input type="hidden" name="' . $k . '[]" value="' . e($x) . '">'; elseif (!($k === 'sale' && $f['sort'] === 'deals')) echo '<input type="hidden" name="' . $k . '" value="' . e($v) . '">'; ?><?php if ($list): ?><input type="hidden" name="view" value="list"><?php endif; ?>
<label>Sort by <select name="sort"><?php foreach (['new' => $q !== '' ? 'Best match' : 'Newest', 'low' => 'Price: low to high', 'high' => 'Price: high to low', 'deals' => 'Biggest discount', 'rated' => 'Highest rated'] as $k => $v): ?><option value="<?= $k ?>"<?= $k === $f['sort'] ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label><button class="btn line nojs">Sort</button></form>
<div class="vw"><a href="category.php?<?= e($qs) ?>"<?= $list ? '' : ' aria-current="true"' ?>>Grid</a><a href="category.php?<?= e($qs ? $qs . '&' : '') ?>view=list"<?= $list ? ' aria-current="true"' : '' ?>>List</a></div></div>
<?php if ($chips): ?><div class="chips"><?php foreach ($chips as $c): ?><a href="<?= link_with($f, $c[1]) ?>" aria-label="Remove filter: <?= e($c[0]) ?>"><?= e($c[0]) ?><?= icon('close') ?></a><?php endforeach; ?><a class="clr" href="<?= link_with(['q' => $q, 'cat' => $cat, 'sub' => $f['sub']], []) ?>">Clear all</a></div><?php endif; ?>
<?php if ($items): ?><div class="grid<?= $list ? ' rowsv' : '' ?>" data-feed="<?= e($qs) ?>" data-from="<?= count($items) ?>" data-total="<?= $total ?>"><?= cards($items, 6) ?></div>
<?php else: ?><div class="empty"><h2>No items match</h2><p><?= $chips ? 'Try removing a filter.' : 'Check the spelling, or try a shorter search.' ?></p><a class="btn" href="<?= $chips ? link_with(['q' => $q, 'cat' => $cat], []) : 'category.php' ?>"><?= $chips ? 'Clear filters' : 'Browse everything' ?></a></div><?php endif; ?>
</div></div>
<?php include 'footer.php'; ?>
