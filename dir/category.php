<?php /* build 5 */
require 'db-connect.php';
$f = filters_from_get(); $q = $f['q']; $cat = $f['cat'];
$total = find_products($f, 0, 1, true); $items = find_products($f, 0, 24);
$conds = array_column(rows('SELECT DISTINCT Cond FROM products ORDER BY Cond'), 'Cond');
$heading = $q !== '' ? 'Results for “' . $q . '”' : ($f['gift'] && $f['max'] ? 'Gifts under $' . (float)$f['max'] : ($f['sort'] === 'deals' ? 'Deals' : ($cat !== '' ? $cat : 'Everything')));
$title = $heading . ' – Pyne';
$qs = http_build_query(array_filter($f, function ($v) { return $v !== '' && $v !== 0 && $v !== 0.0; }));
function link_with($f, $ch) { return 'category.php?' . e(http_build_query(array_filter(array_merge($f, $ch), function ($v) { return $v !== '' && $v !== 0 && $v !== 0.0; }))); }
include 'header.php';
?>
<div class="listing">
<div class="lhead"><h1><?= e($heading) ?></h1><p><?= $total ?> item<?= $total === 1 ? '' : 's' ?><?= $q !== '' && $cat !== '' ? ' in ' . e($cat) : '' ?></p></div>
<aside class="filt"><details open id="filt"><summary>Filters</summary><form method="get" data-auto>
<input type="hidden" name="q" value="<?= e($q) ?>"><input type="hidden" name="sort" value="<?= e($f['sort']) ?>"><?php if ($f['gift']): ?><input type="hidden" name="gift" value="1"><?php endif; ?>
<fieldset><legend>Category</legend><label class="ck"><input type="radio" name="cat" value=""<?= $cat === '' ? ' checked' : '' ?>> <span>All</span></label>
<?php foreach ($cats = categories() as $c): ?><label class="ck"><input type="radio" name="cat" value="<?= e($c) ?>"<?= $c === $cat ? ' checked' : '' ?>> <span><?= e($c) ?></span></label><?php endforeach; ?></fieldset>
<fieldset><legend>Price</legend><div class="pr2"><label>From <input type="number" name="min" min="0" step="1" value="<?= $f['min'] ? (float)$f['min'] : '' ?>" placeholder="$0"></label><label>To <input type="number" name="max" min="0" step="1" value="<?= $f['max'] ? (float)$f['max'] : '' ?>" placeholder="Any"></label></div></fieldset>
<fieldset><legend>Offers</legend><label class="ck"><input type="checkbox" name="sale" value="1"<?= $f['sale'] ? ' checked' : '' ?>> <span>On sale</span></label></fieldset>
<?php if (count($conds) > 1): ?><fieldset><legend>Condition</legend><label class="ck"><input type="radio" name="cond" value=""<?= $f['cond'] === '' ? ' checked' : '' ?>> <span>Any</span></label><?php foreach ($conds as $c): ?><label class="ck"><input type="radio" name="cond" value="<?= e($c) ?>"<?= $c === $f['cond'] ? ' checked' : '' ?>> <span><?= e($c) ?></span></label><?php endforeach; ?></fieldset><?php endif; ?>
<button class="btn ghost">Show results</button></form></details></aside>
<div class="lmain">
<div class="sortbar"><nav aria-label="Sort by"><?php foreach (['new' => $q !== '' ? 'Best match' : 'Newest', 'deals' => 'Biggest discount', 'low' => 'Lowest price', 'high' => 'Highest price'] as $k => $v): ?><a href="<?= link_with($f, ['sort' => $k, 'sale' => $k === 'deals' ? '1' : ($f['sort'] === 'deals' ? '' : $f['sale'])]) ?>"<?= $k === $f['sort'] ? ' aria-current="true"' : '' ?>><?= $v ?></a><?php endforeach; ?></nav></div>
<?php if ($items): ?><div class="grid" data-feed="<?= e($qs) ?>" data-from="<?= count($items) ?>" data-total="<?= $total ?>"><?= cards($items, 4) ?></div>
<?php else: ?><div class="empty"><img src="assets/img/parcel-s.webp" alt="" width="180" height="180"><h3>Nothing matched</h3><p>Try a shorter search, or clear the filters.</p><a class="btn" href="category.php">See everything</a></div><?php endif; ?>
</div></div>
<?php include 'footer.php'; ?>
