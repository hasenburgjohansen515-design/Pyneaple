<?php /* build 6 */
// Pieces of HTML used both on full pages and inside the slide-out panels.
if (!isset($conn)) { http_response_code(404); exit; }

function ship_bar($t) {
    $pct = $t['free'] > 0 ? min(100, round($t['sub'] / $t['free'] * 100)) : 100;
    return '<div class="shipbar' . ($t['left'] <= 0 ? ' done' : '') . '"><p>' . ($t['left'] > 0 ? '<b>' . money($t['left']) . '</b> away from free shipping' : 'You’ve got free shipping') . '</p><div class="track-bar"><i style="width:' . $pct . '%"></i><span style="left:clamp(17px,' . $pct . '%,calc(100% - 17px))">' . icon('truck') . '</span></div></div>';
}
function sums($t) {
    $h = '<dl class="sums"><div><dt>Subtotal</dt><dd>' . money($t['sub']) . '</dd></div><div><dt>Shipping</dt><dd>' . ($t['ship'] > 0 ? money($t['ship']) : 'Free') . '</dd></div>';
    if ($t['off'] > 0) $h .= '<div class="less"><dt>Coupon: ' . e($t['coupon']['label']) . '</dt><dd>−' . money($t['off']) . '</dd></div>';
    return $h . '<div class="tot"><dt>Total</dt><dd>' . money($t['total']) . '</dd></div></dl>';
}
function cart_lines($t) {
    $h = ($t['note'] ? '<p class="flash err">' . e($t['note']) . '</p>' : '') . '<ul class="lines">';
    foreach ($t['items'] as $l) {
        $u = 'product.php?id=' . (int)$l['p']['ID'];
        $h .= '<li><a class="lt" href="' . $u . '">' . img($l['img']) . '</a><div class="li"><a href="' . $u . '">' . e($l['p']['Name']) . '</a>' . ($l['opt'] ? '<small>' . e($l['opt']) . '</small>' : '') . (($x = eta($l['p'])) ? '<small>Arrives ' . e($x) . '</small>' : '') .
            '<form method="post" action="cart.php" class="qf">' . csrf_field() . '<input type="hidden" name="key" value="' . e($l['key']) . '"><div class="step"><button type="button" data-step="-1" aria-label="One fewer">−</button><input type="number" name="qty" value="' . $l['qty'] . '" min="0" max="' . min(99, stock($l['p']) ?? 99) . '" aria-label="Quantity of ' . e($l['p']['Name']) . '"><button type="button" data-step="1" aria-label="One more">+</button></div><button class="lnk nojs" name="action" value="set">Update</button><button class="lnk" name="action" value="remove" aria-label="Remove ' . e($l['p']['Name']) . '">Remove</button></form></div><b class="lp">' . money($l['line']) . '</b></li>';
    }
    return $h . '</ul>';
}
function coupon_picker($t) {
    if (!$t['items']) return '';
    if (!uid()) return '<p class="hint"><a href="login.php?next=cart.php">Sign in</a> to use coupons.</p>';
    if (!$t['wallet']) return '<p class="hint"><a href="coupons.php">Collect a coupon</a> to save on this order.</p>';
    $cur = $t['coupon']['id'] ?? -1;
    $h = '<form method="post" action="cart.php" class="cpf">' . csrf_field() . '<input type="hidden" name="action" value="coupon"><label>Coupon <select name="coupon">';
    foreach ($t['wallet'] as $w) $h .= '<option value="' . (int)$w['id'] . '"' . ((int)$w['id'] === (int)$cur ? ' selected' : '') . ($w['ok'] ? '' : ' disabled') . '>' . e($w['label']) . ($w['ok'] ? ' (saves ' . money($w['save']) . ')' : ($t['sub'] < $w['min_sub'] ? ' (add ' . money($w['min_sub'] - $t['sub']) . ' more)' : ' (no savings here)')) . '</option>';
    return $h . '<option value="-1"' . ((int)$cur === -1 ? ' selected' : '') . '>No coupon</option></select></label><button class="lnk nojs">Use</button></form>';
}
function cart_panel() {
    $t = cart_totals();
    if (!$t['items']) return ($t['note'] ? '<p class="flash err">' . e($t['note']) . '</p>' : '') . '<div class="empty"><img src="assets/img/parcel-s.webp" alt="" width="180" height="180"><h3>Your cart is empty</h3><p>Add something and it will show up here.</p><a class="btn" href="category.php?sort=deals">Shop deals</a></div>';
    $h = ship_bar($t) . cart_lines($t);
    if ($t['left'] > 0) {   // something small that would unlock free shipping
        $in = array_map('intval', array_column(array_column($t['items'], 'p'), 'ID'));
        $add = rows('SELECT * FROM products WHERE Price>=? AND ID NOT IN (' . implode(',', $in) . ') ORDER BY Price, ID LIMIT 3', 'd', [$t['left']]);
        if ($add) { $h .= '<div class="topup"><h3>Add one of these for free shipping</h3>'; foreach ($add as $p) $h .= '<a href="product.php?id=' . (int)$p['ID'] . '">' . img(main_img($p)) . '<span>' . e($p['Name']) . '<b>' . money($p['Price']) . '</b></span></a>'; $h .= '</div>'; }
    }
    return $h . '<div class="cfoot">' . coupon_picker($t) . sums($t) . '<a class="btn big" href="checkout.php">Check out</a><a class="lnk" href="cart.php">View full cart</a></div>';
}
function drop_panel() {
    $s = drop_state(); $pr = drop_prizes(); $sum = max(1, array_sum(array_column($pr, 'weight')));
    $h = '<div class="drop">';
    if (setting('drop_on') !== '1' || !$pr) return $h . '<p>The Daily Drop is taking a break. Check back soon.</p></div>';
    $can = $s && $s['agreed'] && $s['plays'] > 0;
    $h .= '<div class="branch"' . ($can ? '' : ' data-off') . '><svg viewBox="0 0 400 90" preserveAspectRatio="none" aria-hidden="true"><path d="M-5 22C90 44 300 6 405 34" fill="none" stroke="#5b3a22" stroke-width="9" stroke-linecap="round"/><g stroke="#2d8a5c" stroke-width="3" stroke-linecap="round">';
    for ($i = 0; $i < 46; $i++) { $x = 6 + $i * 8.6; $y = 27 + 7 * sin($i / 7); $h .= '<path d="M' . $x . ' ' . round($y, 1) . 'l' . (($i % 2) ? 11 : 7) . ' ' . (($i % 2) ? -20 : 24) . '"/>'; }
    $h .= '</g></svg>';
    foreach (['left', 'middle', 'right'] as $i => $n) $h .= '<button type="button" class="cone" data-cone style="--i:' . $i . '"' . ($can ? '' : ' disabled') . ' aria-label="Shake the ' . $n . ' cone"><span class="str"></span><img src="assets/img/cone.webp?v=4" alt="" width="120" height="120"></button>';
    $h .= '<div class="won" data-won aria-live="polite" hidden></div></div>';
    if (!$s) $h .= '<h3>Shake a cone, win a coupon</h3><p>One free play every day. Sign in so your coupons and streak are saved.</p><a class="btn big" href="login.php?next=drop.php">Sign in to play</a>';
    elseif (!$s['agreed']) $h .= '<h3>Shake a cone, win a coupon</h3><p>One free play every day, and every play wins something.</p><form class="agree" data-drop="agree"><label class="ck"><input type="checkbox" required> <span>I’m 18 or older and I’ve read the <a href="help.php#drop">rules</a>.</span></label><button class="btn big">Start playing</button></form>';
    else {
        $h .= '<h3>' . ($s['plays'] > 0 ? 'Pick a cone' : 'That’s all for today') . '</h3><p>' . ($s['plays'] > 0 ? $s['plays'] . ' ' . ($s['plays'] > 1 ? 'plays' : 'play') . ' left today.' : ($s['bonus'] > 0 ? 'You can still claim a free bonus play.' : 'Your next free play arrives at midnight, Central time.')) . '</p>';
        if ($s['bonus'] > 0) $h .= '<button type="button" class="btn ghost" data-drop="bonus">Claim a free bonus play (' . $s['bonus'] . ' left)</button>';
        $k = $s['streak'] ? (($s['streak'] - 1) % 7) + 1 : 0;
        $h .= '<div class="streak"><p><b>' . $s['streak'] . ' day streak.</b> Every 7th day adds an extra play.</p><ol aria-hidden="true">';
        for ($i = 1; $i <= 7; $i++) $h .= '<li class="' . ($i <= $k ? 'on' : '') . '">' . $i . '</li>';
        $h .= '</ol></div>';
        if ($w = wallet()) { $h .= '<h4>Your coupons</h4><ul class="mini-w">'; foreach (array_slice($w, 0, 6) as $c) $h .= '<li><b>' . e($c['label']) . '</b><span>Use by ' . date('M j', strtotime($c['expires_at'])) . '</span></li>'; $h .= '</ul>'; }
    }
    $h .= '<details><summary>Prizes and odds</summary><table><tbody>';
    foreach ($pr as $p) $h .= '<tr><td>' . e($p['label']) . '</td><td>' . rtrim(rtrim(number_format($p['weight'] / $sum * 100, 1), '0'), '.') . '%</td></tr>';
    return $h . '</tbody></table><p>No purchase necessary, and buying doesn’t change your odds. Every play has the same odds. Prizes are store coupons with no cash value. Ages 18+. <a href="help.php#drop">Full rules</a></p></details></div>';
}
