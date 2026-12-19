<?php
// Set $title (and optionally $q, $cat) before including this file.
$title = $title ?? 'Pyne'; $q = $q ?? ''; $cat = $cat ?? '';
$cats = categories();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<link rel="icon" href="favicon.ico">
<link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="promo"><span>🚚 Free shipping on orders $25+</span><span>↩ Free returns within 60 days</span><span>🛡 Pyne Purchase Protection</span></div>
<header>
<div class="top">
<a class="logo" href="index.php">pyne<span>.</span></a>
<form class="search" action="category.php" method="get" role="search">
<select name="cat" aria-label="Category"><option value="">All</option>
<?php foreach ($cats as $c): ?><option <?= $c === $cat ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
</select>
<input type="search" name="q" value="<?= e($q) ?>" placeholder="Search for anything" aria-label="Search Pyne">
<button type="submit">Search</button>
</form>
<?php if (!empty($_SESSION['uid'])): ?>
<span class="acct">Hello, <?= e($_SESSION['username']) ?><br><a href="logout.php"><b>Log out</b></a></span>
<?php else: ?>
<a class="acct" href="login.php">Hello, sign in<br><b>Log in or register</b></a>
<?php endif; ?>
<a class="cart" href="cart.php" aria-label="Cart">🛒 Cart<i id="cn"><?= cart_count() ?></i></a>
</div>
<nav class="cats"><div>
<a href="category.php">All</a><a href="category.php?sort=deals">Deals</a>
<?php foreach ($cats as $c): ?><a href="category.php?cat=<?= urlencode($c) ?>"><?= e($c) ?></a><?php endforeach; ?>
</div></nav>
</header>
<div class="trust"><div><span><b>✔</b> Verified sellers</span><span><b>✔</b> Secure checkout</span><span><b>✔</b> Refund for any issue</span></div></div>
<main>
