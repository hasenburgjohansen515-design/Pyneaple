<?php /* build 7 */
// Set $title (and optionally $q, $cat, $plain) before including this file.
$title = $title ?? 'Pyne'; $q = $q ?? ''; $cat = $cat ?? ''; $cats = categories(); $cc = cart_count(); $sc = count(saved_ids());
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc ?? 'Shop electronics, home, toys, clothing and sporting goods at Pyne.') ?>">
<meta name="csrf" content="<?= csrf() ?>">
<meta name="theme-color" content="#0f4c45">
<link rel="icon" href="favicon.ico">
<link rel="preload" href="assets/fonts/franklin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('styles.css') ?>">
<script>document.documentElement.classList.add('js')</script>
</head>
<body<?= snow_season() ? ' data-snow="1"' : '' ?>>
<a class="skip" href="#main">Skip to content</a>
<?php if (setting('announce') !== ''): ?><div class="note-bar"><?= e(str_replace('{free}', '$' . (float)setting('free_ship'), setting('announce'))) ?></div><?php endif; ?>
<header class="head" id="head"><div class="hi">
<div class="bar">
<button type="button" class="hb menu-btn" data-open="menu" aria-label="Menu"><?= icon('menu') ?></button>
<a class="logo" href="index.php" aria-label="Pyne home">pyne<i></i></a>
<form class="search" action="category.php" method="get" role="search" autocomplete="off">
<select name="cat" aria-label="Search in"><option value="">All</option><?php foreach ($cats as $c): ?><option <?= $c === $cat ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
<input type="search" name="q" id="q" value="<?= e($q) ?>" maxlength="100" placeholder="Search Pyne" aria-label="Search Pyne" role="combobox" aria-expanded="false" aria-controls="sugg" aria-autocomplete="list">
<button type="submit" aria-label="Search"><?= icon('search') ?></button>
<div class="sugg" id="sugg" role="listbox" aria-label="Suggestions" hidden></div>
</form>
<nav class="acts" aria-label="Your account">
<a class="hb" href="<?= uid() ? 'account.php' : 'login.php' ?>"><?= icon('user') ?><span><?= uid() ? e($_SESSION['username']) : 'Sign in' ?></span></a>
<a class="hb" href="lists.php"><?= icon('heart') ?><span>Watchlist</span><em id="sn"<?= $sc ? '' : ' hidden' ?>><?= $sc ?></em></a>
<a class="hb" id="cartbtn" href="cart.php" data-open="cart"><?= icon('cart') ?><span>Cart</span><em id="cn"<?= $cc ? '' : ' hidden' ?>><?= $cc ?></em></a>
</nav>
</div>
<nav class="sub" aria-label="Shop"><div>
<button type="button" class="allc" id="mega-btn" aria-expanded="false" aria-controls="mega"><?= icon('menu') ?>All categories</button>
<a href="category.php?sort=deals">Deals</a><a href="category.php?max=25&amp;sort=high">Under $25</a><a href="category.php">New in</a>
<?php foreach (array_slice($cats, 0, 7) as $c): ?><a href="category.php?cat=<?= urlencode($c) ?>"<?= $c === $cat ? ' aria-current="page"' : '' ?>><?= e($c) ?></a><?php endforeach; ?>
<?php if (setting('drop_on') === '1'): ?><a class="dropl" href="drop.php" data-open="drop">Daily Drop</a><?php endif; ?>
</div></nav>
<div class="mega" id="mega" hidden><div>
<?php foreach (array_slice($cats, 0, 12) as $c): ?><section><a class="mc" href="category.php?cat=<?= urlencode($c) ?>"><?= e($c) ?></a>
<ul><?php foreach (array_slice(subcats($c), 0, 8, true) as $sb => $n): ?><li><a href="category.php?cat=<?= urlencode($c) ?>&amp;sub=<?= urlencode($sb) ?>"><?= e($sb) ?></a></li><?php endforeach; ?><li><a href="category.php?cat=<?= urlencode($c) ?>">See all</a></li></ul></section><?php endforeach; ?>
</div></div>
</div></header>
<?php if (setting('setup_error') !== ''): ?><div class="setup" role="status">Store setup isn’t finished: <?= e(setting('setup_error')) ?>. It tries again on every visit.</div><?php endif; ?>
<main id="main">
