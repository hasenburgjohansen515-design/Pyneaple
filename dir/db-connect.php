<?php
// The ONE place that connects to the database and holds shared helpers.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
$cfg = __DIR__ . '/config.local.php';
if (!is_file($cfg)) {
    http_response_code(500);
    exit('Setup needed: copy config.sample.php to config.local.php and fill in your database login.');
}
require $cfg;
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    exit('Could not connect to the database. Check config.local.php.');
}
$conn->set_charset('utf8mb4');

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return '$' . number_format((float)$n, 2); }
function csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_ok() { return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']); }
function go($url) { header('Location: ' . $url); exit; }

// Run a prepared query and return all rows.
function rows($sql, $types = '', $args = []) {
    global $conn;
    $st = $conn->prepare($sql);
    if (!$st) return [];
    if ($args) $st->bind_param($types, ...$args);
    $st->execute();
    $r = $st->get_result();
    $out = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $out;
}
function categories() {
    static $c = null;
    if ($c === null) $c = array_column(rows("SELECT Category FROM products WHERE Category<>'' GROUP BY Category ORDER BY COUNT(*) DESC"), 'Category');
    return $c;
}

// Cart lives in the session: [product id => quantity]. Prices always come from the database.
function cart_count() { return array_sum($_SESSION['cart'] ?? []); }
function cart_items() {
    $c = $_SESSION['cart'] ?? [];
    if (!$c) return [[], 0];
    $ids = array_map('intval', array_keys($c));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $items = []; $sub = 0;
    foreach (rows("SELECT * FROM products WHERE ID IN ($in)", str_repeat('i', count($ids)), $ids) as $r) {
        $r['qty'] = (int)$c[(int)$r['ID']];
        $r['line'] = $r['Price'] * $r['qty'];
        $sub += $r['line'];
        $items[] = $r;
    }
    return [$items, $sub];
}
function shipping($sub) { return ($sub == 0 || $sub >= 25) ? 0 : 4.99; }

// Product pictures: real image if the URL looks valid, otherwise a category emoji.
function emoji_for($cat) {
    $m = ['electronics'=>'🎧','consoles'=>'🎮','accessories'=>'🔌','furniture'=>'🛋️','appliances'=>'🧊','fashion'=>'👗','home'=>'🏠','toys'=>'🧸','beauty'=>'💄','sports'=>'🏀'];
    return $m[strtolower(trim((string)$cat))] ?? '🛍️';
}
function thumb($p) {
    $u = trim($p['Image_URL'] ?? '');
    $em = emoji_for($p['Category'] ?? '');
    if ($u !== '' && preg_match('#^https?://#i', $u) && stripos($u, 'example.com') === false) {
        return '<img src="' . e($u) . '" alt="' . e($p['Name']) . '" loading="lazy" referrerpolicy="no-referrer" onerror="this.outerHTML=\'<span class=emo>' . $em . '</span>\'">';
    }
    return '<span class="emo">' . $em . '</span>';
}
function discount($p) {
    $m = (float)($p['Market_Price'] ?? 0); $pr = (float)$p['Price'];
    return ($m > $pr && $pr > 0) ? (int)round((1 - $pr / $m) * 100) : 0;
}
function price_html($p) {
    $off = discount($p);
    return '<div class="pr">' . money($p['Price']) . ($off ? '<s>' . money($p['Market_Price']) . '</s>' : '') . '</div>';
}
function add_form($id, $label = 'Add to cart', $qty = null) {
    return '<form method="post" action="cart.php" class="addf">' . csrf_field() .
        '<input type="hidden" name="action" value="add"><input type="hidden" name="id" value="' . (int)$id . '">' .
        ($qty ? '<label class="qty">Qty <input type="number" name="qty" value="1" min="1" max="99"></label>' : '') .
        '<button class="add" type="submit">' . $label . '</button></form>';
}
function card($p) {
    $id = (int)$p['ID']; $off = discount($p);
    return '<div class="p"><div class="im"><a class="ia" href="product.php?id=' . $id . '" tabindex="-1" aria-hidden="true">' . thumb($p) . '</a>' .
        ($off ? '<span class="tag">-' . $off . '%</span>' : '') .
        '<button type="button" class="heart" data-id="' . $id . '" aria-label="Save">♡</button></div>' .
        '<h4><a href="product.php?id=' . $id . '">' . e($p['Name']) . '</a></h4>' . price_html($p) . add_form($id) . '</div>';
}
