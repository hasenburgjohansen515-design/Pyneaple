</main>
<a class="totop" href="#main">Back to top</a>
<footer class="foot"><div>
<nav aria-label="Shop"><h2>Shop</h2><?php foreach (array_slice($cats, 0, 6) as $c): ?><a href="category.php?cat=<?= urlencode($c) ?>"><?= e($c) ?></a><?php endforeach; ?><a href="category.php?sort=deals">Deals</a></nav>
<nav aria-label="Your account"><h2>Your account</h2><a href="account.php">Orders and tracking</a><a href="lists.php">Watchlist</a><a href="coupons.php">Coupons</a><a href="drop.php">Daily Drop</a><a href="cart.php">Cart</a></nav>
<nav aria-label="Help"><h2>Help</h2><a href="help.php#shipping">Shipping rates and times</a><a href="help.php#returns">Returns and refunds</a><a href="help.php#drop">Daily Drop rules</a><a href="help.php#privacy">Privacy</a><?php if (setting('email')): ?><a href="help.php#contact">Contact us</a><?php endif; ?></nav>
<div class="fb"><a class="logo" href="index.php">pyne<i></i></a><p>Free shipping on orders over <?= money(setting('free_ship')) ?>.<?= (int)setting('return_days') > 0 ? ' ' . (int)setting('return_days') . '-day returns.' : '' ?></p><button type="button" class="snowt" id="snowt" hidden><?= icon('snow') ?><span>Turn snow off</span></button>
<p class="copy">© <?= date('Y') ?> <?= e(setting('company') ?: 'Pyne') ?></p></div>
</div></footer>
<nav class="dock" aria-label="Quick links">
<a href="index.php"><?= icon('home') ?>Home</a><button type="button" data-open="menu"><?= icon('menu') ?>Shop</button>
<?php if (setting('drop_on') === '1'): ?><a href="drop.php" data-open="drop"><?= icon('cone') ?>Drop</a><?php endif; ?>
<a href="lists.php"><?= icon('heart') ?>Watchlist</a><a href="cart.php" data-open="cart"><?= icon('cart') ?>Cart<em data-cn<?= $cc ? '' : ' hidden' ?>><?= $cc ?></em></a>
</nav>
<dialog class="side left" id="d-menu" aria-label="Menu"><div class="dh"><h2>Shop</h2><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button></div><div class="db menu">
<a href="category.php?sort=deals">Deals</a><a href="category.php?max=25&amp;sort=high">Under $25</a><a href="category.php">New in</a><hr>
<?php foreach ($cats as $c): ?><a class="mc" href="category.php?cat=<?= urlencode($c) ?>"><?= e($c) ?></a><?php endforeach; ?><hr>
<a href="<?= uid() ? 'account.php' : 'login.php' ?>"><?= uid() ? 'Your account' : 'Sign in or register' ?></a><a href="help.php">Help</a></div></dialog>
<dialog class="side" id="d-cart" aria-label="Your cart"><div class="dh"><h2>Your cart</h2><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button></div><div class="db" data-body></div></dialog>
<dialog class="side drop-side" id="d-drop" aria-label="Daily Drop"><div class="dh"><h2>Daily Drop</h2><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button></div><div class="db" data-body></div></dialog>
<dialog class="pop" id="d-quick" aria-label="Choose options"><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button><div data-body></div></dialog>
<dialog class="pop small" id="d-list" aria-label="Add to a list"><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button><div data-body></div></dialog>
<div class="toast" id="toast" role="status" popover="manual"></div>
<script src="<?= asset('app.js') ?>" defer onerror="document.documentElement.classList.remove('js')"></script>
</body>
</html>
<?php /* build 6 */ ?>
