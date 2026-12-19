</main>
<footer class="foot"><div>
<div class="fb"><a class="logo" href="index.php">pyne<i></i></a><p>Everyday things at fair prices.</p>
<button type="button" class="snowt" id="snowt" hidden><?= icon('snow') ?><span>Turn snow off</span></button></div>
<nav aria-label="Shop"><h2>Shop</h2><a href="category.php?sort=deals">Deals</a><a href="category.php">New in</a><a href="index.php#gifts">Gift ideas</a><a href="coupons.php">Coupons</a></nav>
<nav aria-label="You"><h2>You</h2><a href="account.php">Your orders</a><a href="lists.php">Watchlist</a><a href="cart.php">Cart</a><a href="drop.php">Daily Drop</a></nav>
<nav aria-label="Help"><h2>Help</h2><a href="help.php#shipping">Shipping</a><a href="help.php#returns">Returns</a><a href="help.php#drop">Daily Drop rules</a><a href="help.php#privacy">Privacy</a></nav>
</div></footer>
<nav class="dock" aria-label="Quick links">
<a href="index.php"><?= icon('home') ?>Home</a><button type="button" data-open="menu"><?= icon('menu') ?>Shop</button>
<?php if (setting('drop_on') === '1'): ?><a class="dk" href="drop.php" data-open="drop"><img src="assets/img/cone-s.webp?v=3" alt="" width="44" height="44">Drop</a><?php endif; ?>
<a href="lists.php"><?= icon('heart') ?>Watchlist</a><a href="cart.php" data-open="cart"><?= icon('cart') ?>Cart<em data-cn<?= $cc ? '' : ' hidden' ?>><?= $cc ?></em></a>
</nav>
<?php if (setting('drop_on') === '1' && empty($plain)): ?><a class="fab" href="drop.php" data-open="drop"><img src="assets/img/cone-s.webp?v=3" alt="" width="56" height="56"><span>Daily Drop</span></a><?php endif; ?>
<dialog class="side left" id="d-menu" aria-label="Menu"><div class="dh"><h2>Shop</h2><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button></div><div class="db menu">
<a href="category.php?sort=deals">Deals</a><a href="index.php#gifts">Gift ideas</a><a href="category.php">New in</a><hr>
<?php foreach ($cats as $c): ?><a class="mc" href="category.php?cat=<?= urlencode($c) ?>"><?= img(category_img($c)) ?><?= e($c) ?></a><?php endforeach; ?><hr>
<a href="<?= uid() ? 'account.php' : 'login.php' ?>"><?= uid() ? 'Your account' : 'Sign in or register' ?></a><a href="help.php">Help</a></div></dialog>
<dialog class="side" id="d-cart" aria-label="Your cart"><div class="dh"><h2>Your cart</h2><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button></div><div class="db" data-body></div></dialog>
<dialog class="side drop-side" id="d-drop" aria-label="Daily Drop"><div class="dh"><h2>Daily Drop</h2><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button></div><div class="db" data-body></div></dialog>
<dialog class="pop" id="d-quick" aria-label="Choose options"><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button><div data-body></div></dialog>
<dialog class="pop small" id="d-list" aria-label="Add to a list"><button type="button" class="x" data-close aria-label="Close"><?= icon('close') ?></button><div data-body></div></dialog>
<div class="toast" id="toast" role="status" popover="manual"></div>
<script src="<?= asset('app.js') ?>" defer onerror="document.documentElement.classList.remove('js')"></script>
</body>
</html>
<?php /* build 4 */ ?>
