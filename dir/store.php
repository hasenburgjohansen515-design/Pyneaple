<?php /* build 7 */
// Shared store code: settings, products, cart, coupons, watchlists and the Daily Drop.
if (!isset($conn)) { http_response_code(404); exit; }

// ---------- Basics ----------
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return '$' . number_format((float)$n, 2); }
function go($url) { header('Location: ' . $url); exit; }
function csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_ok() {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}
function uid() { return (int)($_SESSION['uid'] ?? 0); }
function post($k, $max = 500) { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim(str_replace("\r\n", "\n", $v)), 0, $max) : ''; }
function get($k, $max = 120) { $v = $_GET[$k] ?? ''; return is_string($v) ? mb_substr(trim(str_replace("\r\n", "\n", $v)), 0, $max) : ''; }
function asset($f) { return $f . '?v=' . (@filemtime(__DIR__ . '/' . $f) ?: 1); }
// Only ever send people back to our own pages after signing in.
function safe_next($n) { return is_string($n) && preg_match('/^[a-z\-]+\.php(\?[A-Za-z0-9=&_%\-]*)?$/', $n) ? $n : 'index.php'; }

// Settings you can change in Admin > Settings. These are the starting values.
function settings($fresh = false) {
    static $s = null;
    if ($s === null || $fresh) {
        $s = ['schema' => '0', 'demo_loaded' => '', 'announce' => '', 'free_ship' => '25', 'ship_fee' => '4.99',
            'return_days' => '60', 'delivery' => '', 'company' => '', 'setup_error' => '', 'email' => '', 'snow' => 'off', 'drop_on' => '1', 'coupons_on' => '1'];
        foreach (rows('SELECT k, v FROM settings') as $r) $s[$r['k']] = $r['v'];
    }
    return $s;
}
function setting($k) { return settings()[$k] ?? ''; }
function set_setting($k, $v) { run('REPLACE INTO settings (k, v) VALUES (?,?)', 'ss', [$k, $v]); settings(true); }
function snow_season() { $s = setting('snow'); return $s === 'on' || ($s === 'auto' && in_array((int)date('n'), [12, 1], true)); }

// Slows down password guessing: 12 wrong tries in 15 minutes locks that visitor out for a while.
function too_many_tries() {
    run('DELETE FROM login_tries WHERE at < ?', 'i', [time() - 900]);
    return (int)(row('SELECT COUNT(*) n FROM login_tries WHERE ip=?', 's', [$_SERVER['REMOTE_ADDR'] ?? ''])['n'] ?? 0) >= 12;
}
function count_try() { run('INSERT INTO login_tries (ip, at) VALUES (?,?)', 'si', [$_SERVER['REMOTE_ADDR'] ?? '', time()]); }

function icon($n) {
    static $p = [
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c1-4 4-6 7.5-6s6.500 2 7.500 6"/>',
        'heart' => '<path d="M12 20.300C6 16 3 12.700 3 8.900 3 6.200 5.100 4.200 7.600 4.200c1.800 0 3.400 1 4.400 2.600 1-1.600 2.600-2.600 4.400-2.600 2.500 0 4.600 2 4.600 4.700 0 3.800-3 7.100-9 11.400Z"/>',
        'cart' => '<path d="M3 4h2.200l2.300 11h10.200l2.300-8H6.200"/><circle cx="9" cy="19.500" r="1.500"/><circle cx="16.500" cy="19.500" r="1.500"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h10"/>', 'close' => '<path d="m6 6 12 12M18 6 6 18"/>', 'left' => '<path d="m14.500 5.500-6.500 6.500 6.500 6.500"/>', 'right' => '<path d="m9.500 5.500 6.500 6.500-6.500 6.500"/>',
        'down' => '<path d="m6 9.500 6 6 6-6"/>', 'plus' => '<path d="M12 5v14M5 12h14"/>', 'check' => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'home' => '<path d="M4 11 12 4l8 7v9h-5.500v-5.500h-5V20H4Z"/>', 'truck' => '<path d="M2.500 6h11.500v10.500H2.500zM14 10h4l3.500 3.500v3H14"/><circle cx="7" cy="18" r="1.800"/><circle cx="17.500" cy="18" r="1.800"/>',
        'return' => '<path d="M4 9h10.500a5 5 0 0 1 0 10H8M4 9l4-4M4 9l4 4"/>', 'box' => '<path d="m12 3 8 4.200v9.600L12 21l-8-4.200V7.200ZM4 7.200l8 4.300 8-4.300M12 11.500V21"/>',
        'cone' => '<path d="M12 3c4.500 2 6.500 5.500 6.500 9.500S16 20.500 12 21c-4-.500-6.500-4.500-6.500-8.500S7.500 5 12 3Z"/><path d="M7 8.500c2 2 3.200 2.500 5 2.500s3-.500 5-2.500M5.700 13.500c2.200 2 4 2.600 6.300 2.600s4.100-.600 6.300-2.600"/>',
        'zoom' => '<circle cx="11" cy="11" r="6.500"/><path d="m16 16 4.500 4.500M11 8.500v5M8.500 11h5"/>', 'snow' => '<path d="M12 3v18M4.200 7.500l15.600 9M19.800 7.500l-15.600 9M9.500 4.500 12 7l2.500-2.500M9.500 19.500 12 17l2.500 2.500"/>',
        'trash' => '<path d="M5 7h14M9.500 7V4.500h5V7M7 7l.800 13h8.400L17 7"/>', 'camera' => '<path d="M3.500 8h4L9 5.500h6L16.500 8h4v11.500h-17Z"/><circle cx="12" cy="13.500" r="3.500"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

// ---------- Products ----------
function list_of($t) { return array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', (string)$t)), 'strlen')); }
// "Material: Steel" on each line becomes ['Material' => 'Steel'].
function specs($p) { $o = []; foreach (list_of($p['Specs'] ?? '') as $l) { $x = explode(':', $l, 2); if (isset($x[1]) && trim($x[1]) !== '') $o[trim($x[0])] = trim($x[1]); } return $o; }
// null means you don't track stock for this item.
function stock($p) { return isset($p['Stock']) ? max(0, (int)$p['Stock']) : null; }
// Skips weekends and the US holidays when carriers don't deliver.
function workdays($n) {
    $d = strtotime('today');
    while ($n > 0) {
        $d = strtotime('+1 day', $d); $y = date('Y', $d);
        $off = [$y . '-01-01', $y . '-07-04', $y . '-12-25', date('Y-m-d', strtotime("last monday of may $y")), date('Y-m-d', strtotime("first monday of september $y")), date('Y-m-d', strtotime("fourth thursday of november $y"))];
        if (date('N', $d) < 6 && !in_array(date('Y-m-d', $d), $off, true)) $n--;
    }
    return $d;
}
// Delivery window, or '' when you haven't set one. Nothing is ever guessed.
function eta($p, $short = false) {
    $a = (int)($p['Ship_Min'] ?? 0); $b = (int)($p['Ship_Max'] ?? 0);
    if ($b < 1) return '';
    $x = workdays(max(1, min($a ?: $b, $b))); $y = workdays($b);
    if ($short) return date('M j', $y);
    return $x === $y ? date('M j', $y) : date('M j', $x) . ' to ' . date(date('n', $x) === date('n', $y) ? 'j' : 'M j', $y);
}
function ship_text($price) { return $price >= (float)setting('free_ship') ? 'Free shipping' : money(setting('ship_fee')) . ' shipping'; }
const FILLER = 'assets/img/parcel.webp';
function ok_img($u) { $u = trim((string)$u); return $u !== '' && (preg_match('#^https?://#i', $u) ? stripos($u, 'example.com') === false : (bool)preg_match('#^(assets/img|uploads)/[\w\-./]+$#', $u)) ? $u : ''; }
function main_img($p) { return ok_img($p['Image_URL'] ?? '') ?: FILLER; }
// The number at the end makes browsers fetch pictures again after an update. Raise it when you replace one.
const PIC_V = '?v=4';
function big_img($u) { return strpos($u, 'assets/img/') === 0 ? $u . PIC_V : $u; }
function small_img($u) { return strpos($u, 'assets/img/') === 0 ? str_replace('.webp', '-s.webp', $u) . PIC_V : $u; }
function img($u, $alt = '', $small = true, $extra = '') {
    return '<img src="' . e($small ? small_img($u) : big_img($u)) . '" alt="' . e($alt) . '" width="900" height="900" decoding="async" referrerpolicy="no-referrer" data-f="' . FILLER . '" ' . ($extra ?: 'loading="lazy"') . '>';
}
function gallery($p) {
    $g = [main_img($p)];
    foreach (preg_split('/\s*[\r\n]+\s*/', (string)($p['Gallery'] ?? '')) as $u) if ($u = ok_img($u)) $g[] = $u;
    return array_values(array_unique($g));
}
// Options look like [{"name":"Color","values":[{"label":"Forest","hex":"#1d5a50","img":"..."}]}]
function options($p) {
    $o = json_decode((string)($p['Options'] ?? ''), true); $out = [];
    foreach (is_array($o) ? $o : [] as $g) if (!empty($g['name']) && !empty($g['values']) && is_array($g['values'])) $out[] = $g;
    return $out;
}
function discount($p) {
    $m = (float)($p['Market_Price'] ?? 0); $pr = (float)$p['Price'];
    return ($m > $pr && $pr > 0) ? (int)floor((1 - $pr / $m) * 100) : 0;
}
function price_html($p) {
    $off = discount($p);
    return '<span class="price' . ($off ? ' sale' : '') . '">' . money($p['Price']) . ($off ? ' <s>' . money($p['Market_Price']) . '</s>' : '') . '</span>';
}
function categories() {
    static $c = null;
    if ($c === null) $c = array_column(rows("SELECT Category FROM products WHERE Category<>'' GROUP BY Category ORDER BY COUNT(*) DESC, Category"), 'Category');
    return $c;
}
// One picture per category, for menus and tiles.
function category_img($cat) {
    static $m = [];
    if (!isset($m[$cat])) $m[$cat] = main_img(row("SELECT Image_URL FROM products WHERE Category=? ORDER BY (Image_URL LIKE 'assets/%' OR Image_URL LIKE 'uploads/%') DESC, ID LIMIT 1", 's', [$cat]) ?: []);
    return $m[$cat];
}
function ratings($ids) {
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) return [];
    $o = [];
    foreach (rows('SELECT product_id, AVG(rating) a, COUNT(*) n FROM reviews WHERE product_id IN (' . implode(',', $ids) . ') GROUP BY product_id') as $r) $o[$r['product_id']] = [(float)$r['a'], (int)$r['n']];
    return $o;
}
function stars($avg, $n = null) {
    return '<span class="stars" style="--r:' . round($avg / 5 * 100) . '%" role="img" aria-label="' . number_format($avg, 1) . ' out of 5 stars"></span>' . ($n !== null ? '<span class="rn">' . number_format($avg, 1) . ' (' . $n . ')</span>' : '');
}

// Every product grid (category pages, search, endless scroll) goes through here.
function get_list($k) { $v = $_GET[$k] ?? []; return array_slice(array_values(array_unique(array_filter(array_map(function ($x) { return is_string($x) ? mb_substr(trim($x), 0, 80) : ''; }, (array)$v), 'strlen'))), 0, 12); }
function filters_from_get() {
    $s = get('sort');
    return ['q' => get('q'), 'cat' => get('cat'), 'sub' => get('sub', 80), 'sort' => in_array($s, ['new', 'deals', 'low', 'high', 'rated', 'foryou'], true) ? $s : 'new',
        'min' => max(0, (float)get('min')), 'max' => max(0, (float)get('max')), 'sale' => get('sale') === '1' || $s === 'deals' ? '1' : '', 'stock' => get('stock') === '1' ? '1' : '',
        'rating' => min(5, max(0, (int)get('rating'))), 'cond' => get_list('cond'), 'brand' => get_list('brand'), 'color' => get_list('color'), 'size' => get_list('size')];
}
function clean($f) { return array_filter($f, function ($v) { return $v !== '' && $v !== 0 && $v !== 0.0 && $v !== []; }); }
function find_products($f, $offset = 0, $limit = 24, $countOnly = false) {
    $w = []; $t = ''; $a = [];
    foreach (preg_split('/\s+/', $f['q'] ?? '', 6, PREG_SPLIT_NO_EMPTY) as $word) {
        $l = '%' . addcslashes($word, '%_\\') . '%';
        $w[] = '(Name LIKE ? OR Description LIKE ? OR Category LIKE ? OR Brand LIKE ? OR Subcat LIKE ? OR SKU LIKE ?)'; $t .= 'ssssss'; array_push($a, $l, $l, $l, $l, $l, $l);
    }
    if (($f['cat'] ?? '') !== '') { $w[] = 'Category=?'; $t .= 's'; $a[] = $f['cat']; }
    if (($f['sub'] ?? '') !== '') { $w[] = 'Subcat=?'; $t .= 's'; $a[] = $f['sub']; }
    foreach (['cond' => 'Cond', 'brand' => 'Brand'] as $k => $col) if (!empty($f[$k])) { $w[] = "$col IN (" . implode(',', array_fill(0, count($f[$k]), '?')) . ')'; $t .= str_repeat('s', count($f[$k])); $a = array_merge($a, $f[$k]); }
    foreach (['color', 'size'] as $k) if (!empty($f[$k])) {
        $or = []; foreach ($f[$k] as $v) { $or[] = 'Options LIKE ?'; $t .= 's'; $a[] = '%' . addcslashes('"label":' . json_encode($v, JSON_UNESCAPED_UNICODE), '%_\\') . '%'; }
        $w[] = '(' . implode(' OR ', $or) . ')';
    }
    if (!empty($f['min'])) { $w[] = 'Price>=?'; $t .= 'd'; $a[] = $f['min']; }
    if (!empty($f['max'])) { $w[] = 'Price<=?'; $t .= 'd'; $a[] = $f['max']; }
    if (!empty($f['sale'])) $w[] = 'Market_Price>Price';
    if (!empty($f['stock'])) $w[] = '(Stock IS NULL OR Stock>0)';
    if (!empty($f['rating'])) { $w[] = 'ID IN (SELECT product_id FROM reviews GROUP BY product_id HAVING AVG(rating)>=?)'; $t .= 'i'; $a[] = $f['rating']; }
    $where = $w ? ' WHERE ' . implode(' AND ', $w) : '';
    if ($countOnly) return (int)(row("SELECT COUNT(*) n FROM products$where", $t, $a)['n'] ?? 0);
    $order = ['low' => 'Price, ID', 'high' => 'Price DESC, ID', 'deals' => '(1-Price/Market_Price) DESC, ID', 'rated' => '(SELECT AVG(rating) FROM reviews r WHERE r.product_id=products.ID) DESC, ID DESC'][$f['sort'] ?? ''] ?? 'ID DESC';
    if (($f['q'] ?? '') !== '' && ($f['sort'] ?? 'new') === 'new') { $order = '(Name LIKE ?) DESC, (Name LIKE ?) DESC, ID DESC'; $q = addcslashes($f['q'], '%_\\'); $t .= 'ss'; array_push($a, $q . '%', '%' . $q . '%'); }
    if (($f['sort'] ?? '') === 'foryou') {   // categories you looked at come first, then a steady mix
        $c = recent_categories(); $order = 'CRC32(CONCAT(ID, ?))'; $mix = [date('Ymd')];
        if ($c) { $order = 'Category IN (' . implode(',', array_fill(0, count($c), '?')) . ') DESC, ' . $order; $mix = array_merge($c, $mix); }
        $t .= str_repeat('s', count($mix)); $a = array_merge($a, $mix);
    }
    return rows("SELECT * FROM products$where ORDER BY $order LIMIT " . (int)$limit . ' OFFSET ' . (int)$offset, $t, $a);
}
// What can still be picked in the filter column, with counts.
function facets($f) {
    $o = ['sub' => [], 'brand' => [], 'color' => [], 'size' => [], 'cond' => [], 'hex' => []];
    foreach (find_products(['q' => $f['q'], 'cat' => $f['cat'], 'sub' => $f['sub'], 'sort' => 'low'], 0, 1000) as $p) {
        if (($p['Brand'] ?? '') !== '') $o['brand'][$p['Brand']] = ($o['brand'][$p['Brand']] ?? 0) + 1;
        $o['cond'][$p['Cond']] = ($o['cond'][$p['Cond']] ?? 0) + 1;
        foreach (options($p) as $g) {
            $k = preg_match('/^colou?r$/i', $g['name']) ? 'color' : (strtolower($g['name']) === 'size' ? 'size' : ''); if (!$k) continue;
            foreach ($g['values'] as $v) { $o[$k][$v['label']] = ($o[$k][$v['label']] ?? 0) + 1; if (!empty($v['hex'])) $o['hex'][$v['label']] = $v['hex']; }
        }
    }
    $o['sub'] = $f['cat'] !== '' ? subcats($f['cat']) : [];
    foreach (['brand', 'color'] as $k) arsort($o[$k]);
    return $o;
}
function subcats($cat) { $o = []; foreach (rows("SELECT Subcat, COUNT(*) n FROM products WHERE Category=? AND Subcat<>'' GROUP BY Subcat ORDER BY Subcat", 's', [$cat]) as $r) $o[$r['Subcat']] = (int)$r['n']; return $o; }
// Up to three close alternatives for the comparison table.
function similar($p) { return rows('SELECT * FROM products WHERE ID<>? AND Category=? ORDER BY (Subcat=? AND Subcat<>\'\') DESC, ABS(Price-?), ID LIMIT 3', 'issd', [(int)$p['ID'], (string)$p['Category'], (string)($p['Subcat'] ?? ''), $p['Price']]); }
function sold($ids) {
    $ids = array_values(array_unique(array_map('intval', $ids))); $o = [];
    if ($ids) foreach (rows("SELECT i.product_id, SUM(i.qty) n FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.status IN ('shipped','delivered') AND i.product_id IN (" . implode(',', $ids) . ') GROUP BY i.product_id') as $r) $o[$r['product_id']] = (int)$r['n'];
    return $o;
}
function by_ids($ids) {
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) return [];
    $by = []; $out = [];
    foreach (rows('SELECT * FROM products WHERE ID IN (' . implode(',', $ids) . ')') as $r) $by[(int)$r['ID']] = $r;
    foreach ($ids as $i) if (isset($by[$i])) $out[$i] = $by[$i];
    return $out;
}
function recent_categories() {
    static $c = null;
    if ($c === null) $c = array_slice(array_values(array_unique(array_filter(array_column(by_ids(array_slice($_SESSION['recent'] ?? [], 0, 6)), 'Category')))), 0, 2);
    return $c;
}
// Products real orders had in common with this one. Falls back to picks from the same category.
function goes_with($p) {
    $id = (int)$p['ID'];
    $r = rows("SELECT b.product_id id, COUNT(DISTINCT b.order_id) n FROM order_items a JOIN order_items b ON a.order_id=b.order_id AND b.product_id<>a.product_id JOIN orders o ON o.id=a.order_id AND o.status<>'cancelled' WHERE a.product_id=? GROUP BY b.product_id HAVING n>=2 ORDER BY n DESC LIMIT 2", 'i', [$id]);
    if (count($r) === 2 && count($b = by_ids(array_column($r, 'id'))) === 2) return ['Frequently bought together', array_values($b)];
    return ['Goes well together', rows('SELECT * FROM products WHERE Category=? AND ID<>? ORDER BY ABS(Price-?) , ID LIMIT 2', 'sid', [(string)$p['Category'], $id, $p['Price']])];
}

function cards($list, $eager = 0) {
    $r = ratings(array_column($list, 'ID')); $sd = sold(array_column($list, 'ID')); $h = '';
    foreach ($list as $i => $p) $h .= card($p, $r[$p['ID']] ?? null, $i < $eager, $sd[$p['ID']] ?? 0);
    return $h;
}
function card($p, $rate = null, $eager = false, $sold = 0) {
    $id = (int)$p['ID']; $off = discount($p); $opts = options($p); $g = gallery($p); $url = 'product.php?id=' . $id; $saved = is_saved($id); $left = stock($p); $eta = eta($p, true);
    $h = '<article class="card" data-id="' . $id . '"><div class="im"><a href="' . $url . '" tabindex="-1" aria-hidden="true" class="pic">' . img($g[0], '', true, $eager ? 'fetchpriority="high"' : '') . (isset($g[1]) ? '<img class="alt" data-src="' . e(small_img($g[1])) . '" alt="" referrerpolicy="no-referrer">' : '') . '</a>';
    $h .= '<button type="button" class="heart' . ($saved ? ' on' : '') . '" data-save="' . $id . '" aria-pressed="' . ($saved ? 'true' : 'false') . '" aria-label="Watch ' . e($p['Name']) . '">' . icon('heart') . '</button></div><div class="ct">';
    $h .= '<h3><a href="' . $url . '">' . e($p['Name']) . '</a></h3>';
    if ($rate) $h .= '<div class="rate">' . stars($rate[0], $rate[1]) . '</div>';
    $h .= '<div class="meta">' . price_html($p) . ($off ? ' <span class="off">' . $off . '% off</span>' : '') . '</div>';
    $h .= '<p class="sm">' . e(ship_text((float)$p['Price'])) . ($eta ? '<br>Get it by <b>' . e($eta) . '</b>' : '') . '</p>';
    if ($left === 0) $h .= '<p class="sm low">Out of stock</p>'; elseif ($left !== null && $left <= 5) $h .= '<p class="sm low">Only ' . $left . ' left</p>';
    if (($p['Cond'] ?? 'New') !== 'New') $h .= '<p class="sm">' . e($p['Cond']) . '</p>';
    if ($sold > 4) $h .= '<p class="sm">' . $sold . ' sold</p>';
    if ($opts && !empty($opts[0]['values'][0]['hex']) && count($opts[0]['values']) > 1) {
        $h .= '<div class="dots" data-name="' . e($opts[0]['name']) . '">';
        foreach (array_slice($opts[0]['values'], 0, 4) as $i => $v) $h .= '<button type="button" class="dot' . ($i ? '' : ' on') . '" style="--c:' . e(hex($v['hex'] ?? '')) . '" data-label="' . e($v['label']) . '" data-img="' . e(small_img(ok_img($v['img'] ?? '') ?: $g[0])) . '" aria-label="Show in ' . e($v['label']) . '"></button>';
        $h .= (count($opts[0]['values']) > 4 ? '<a class="sm" href="' . $url . '">+' . (count($opts[0]['values']) - 4) . '</a>' : '') . '</div>';
    }
    if ($left === 0) return $h . '<a class="btn line" href="' . $url . '">See details</a></div></article>';
    $h .= '<form method="post" action="cart.php" class="addf">' . csrf_field() . '<input type="hidden" name="action" value="add"><input type="hidden" name="id" value="' . $id . '">';
    foreach ($opts as $o) $h .= '<input type="hidden" name="opt[' . e($o['name']) . ']" value="' . e($o['values'][0]['label']) . '">';
    $quick = count($opts) > 1 || ($opts && empty($opts[0]['values'][0]['hex']));
    return $h . '<button type="submit" class="btn line plus"' . ($quick ? ' data-quick="' . $id . '"' : '') . ' aria-label="' . ($quick ? 'Choose options for ' : 'Add to cart: ') . e($p['Name']) . '">' . ($quick ? 'Choose options' : 'Add to cart') . '</button></form></div></article>';
}
function hex($c) { return preg_match('/^#[0-9a-f]{3,8}$/i', (string)$c) ? $c : '#999'; }
function shelf($title, $list, $link = '', $linkText = 'See all', $sub = '') {
    if (!$list) return '';
    return '<section class="shelf box"><div class="sh"><div><h2>' . e($title) . '</h2>' . ($sub ? '<p>' . e($sub) . '</p>' : '') . '</div>' . ($link ? '<a class="more" href="' . e($link) . '">' . e($linkText) . '</a>' : '') .
        '<div class="sa"><button type="button" data-dir="-1" aria-label="Scroll left">' . icon('left') . '</button><button type="button" data-dir="1" aria-label="Scroll right">' . icon('right') . '</button></div></div><div class="track" tabindex="-1">' . cards($list) . '</div></section>';
}
// Option pickers. $form ties them to a form elsewhere on the page.
function option_html($p, $form = '') {
    $h = ''; $f = $form ? ' form="' . $form . '"' : '';
    foreach (options($p) as $o) {
        $pics = !empty($o['values'][0]['img']); $sw = !empty($o['values'][0]['hex']);
        $h .= '<fieldset class="opt' . ($pics ? ' pics' : '') . '"><legend>' . e($o['name']) . ': <b data-cur>' . e($o['values'][0]['label']) . '</b></legend><div>';
        foreach ($o['values'] as $i => $v) {
            $im = ok_img($v['img'] ?? '');
            $h .= '<label title="' . e($v['label']) . '"><input type="radio"' . $f . ' name="opt[' . e($o['name']) . ']" value="' . e($v['label']) . '"' . ($i ? '' : ' checked') . ($im ? ' data-img="' . e(big_img($im)) . '"' : '') . '><span>' . ($im ? img($im, $v['label']) : ($sw ? '<i style="--c:' . e(hex($v['hex'] ?? '')) . '"></i>' . e($v['label']) : e($v['label']))) . '</span></label>';
        }
        $h .= '</div></fieldset>';
    }
    return $h;
}
function qty_html($p) { $s = stock($p); return '<div class="step"><button type="button" data-step="-1" aria-label="One fewer">−</button><input type="number" name="qty" value="1" min="1" max="' . ($s === null ? 99 : max(1, min(99, $s))) . '" aria-label="Quantity"><button type="button" data-step="1" aria-label="One more">+</button></div>'; }
function buy_open($id, $attr = '') { return '<form method="post" action="cart.php" class="buy addf"' . $attr . '>' . csrf_field() . '<input type="hidden" name="action" value="add"><input type="hidden" name="id" value="' . (int)$id . '">'; }
function watch_btn($id) { $on = is_saved($id); return '<button type="button" class="btn line heart-btn' . ($on ? ' on' : '') . '" data-save="' . (int)$id . '" aria-pressed="' . ($on ? 'true' : 'false') . '">' . icon('heart') . '<span>' . ($on ? 'Watching' : 'Watch') . '</span></button>'; }
function buy_box($p, $quick = true) { return buy_open($p['ID']) . option_html($p) . '<div class="go">' . qty_html($p) . (stock($p) === 0 ? '<button class="btn big" disabled>Out of stock</button>' : '<button class="btn big" type="submit">Add to cart</button>') . '</div></form>'; }

// ---------- Cart (kept in the session; prices always come from the database) ----------
function cart_raw() {
    $c = $_SESSION['cart'] ?? []; $o = [];
    foreach ($c as $k => $v) {
        if (is_array($v)) $o[$k] = $v; else $o[cart_key((int)$k, '')] = ['id' => (int)$k, 'opt' => '', 'qty' => (int)$v];   // carts from the older site
    }
    return $_SESSION['cart'] = $o;
}
function cart_key($id, $opt) { return 'k' . substr(md5($id . '|' . $opt), 0, 14); }
function cart_count() { return array_sum(array_column(cart_raw(), 'qty')); }
function cart_add($id, $picked, $qty) {
    $p = row('SELECT * FROM products WHERE ID=?', 'i', [$id]);
    if (!$p) return false;
    $txt = [];
    foreach (options($p) as $o) {
        $labels = array_column($o['values'], 'label'); $v = is_array($picked) ? ($picked[$o['name']] ?? '') : '';
        $txt[] = $o['name'] . ': ' . (in_array($v, $labels, true) ? $v : $labels[0]);
    }
    $opt = implode(', ', $txt); $k = cart_key($id, $opt); $c = cart_raw();
    $have = 0; foreach ($c as $l) if ($l['id'] === $id) $have += $l['qty'];
    $left = stock($p); if ($left !== null) { $qty = min($qty, $left - $have); if ($qty < 1) return false; }
    if (!isset($c[$k]) && count($c) >= 60) return false;
    $c[$k] = ['id' => $id, 'opt' => $opt, 'qty' => min(99, ($c[$k]['qty'] ?? 0) + max(1, min(99, $qty)))];
    $_SESSION['cart'] = $c;
    return true;
}
function cart_post() {   // shared by cart.php and api.php
    $a = post('action', 20); $k = post('key', 20); $q = (int)($_POST['qty'] ?? 1);
    if ($a === 'add') return cart_add((int)($_POST['id'] ?? 0), $_POST['opt'] ?? [], $q);
    if ($a === 'bundle') { foreach (array_slice((array)($_POST['ids'] ?? []), 0, 5) as $i) cart_add((int)$i, [], 1); return true; }
    cart_raw();
    if ($a === 'remove' || ($a === 'set' && $q < 1)) { unset($_SESSION['cart'][$k]); return true; }
    if ($a === 'set' && isset($_SESSION['cart'][$k])) { $_SESSION['cart'][$k]['qty'] = min(99, $q); return true; }
    if ($a === 'coupon') { $_SESSION['coupon'] = (int)($_POST['coupon'] ?? 0); return true; }
    return false;
}
function opt_img($p, $opt) {
    foreach (options($p) as $o) foreach ($o['values'] as $v) if (!empty($v['img']) && strpos(', ' . $opt . ',', ', ' . $o['name'] . ': ' . $v['label'] . ',') !== false && ok_img($v['img'])) return $v['img'];
    return main_img($p);
}
// Everything the cart, drawer and checkout show: items, subtotal, shipping, coupon and total.
function cart_totals() {
    $c = cart_raw(); $ps = by_ids(array_column($c, 'id')); $items = []; $sub = 0; $note = ''; $used = [];
    foreach ($c as $k => $l) {
        if (!isset($ps[$l['id']])) { unset($_SESSION['cart'][$k]); continue; }
        $p = $ps[$l['id']]; $left = stock($p);
        if ($left !== null) {   // stock is shared between colors and sizes of the same item
            $can = max(0, $left - ($used[$l['id']] ?? 0));
            if ($l['qty'] > $can) { $note = $can ? 'We lowered “' . $p['Name'] . '” to ' . $can . ', which is all that’s left.' : '“' . $p['Name'] . '” sold out, so we took it out of your cart.'; $l['qty'] = $can; if ($can) $_SESSION['cart'][$k]['qty'] = $can; else { unset($_SESSION['cart'][$k]); continue; } }
            $used[$l['id']] = ($used[$l['id']] ?? 0) + $l['qty'];
        }
        $line = round($p['Price'] * $l['qty'], 2); $sub += $line;
        $items[$k] = ['key' => $k, 'p' => $p, 'opt' => $l['opt'], 'qty' => $l['qty'], 'line' => $line, 'img' => opt_img($p, $l['opt'])];
    }
    $sub = round($sub, 2); $free = (float)setting('free_ship');
    $ship = ($sub == 0 || $sub >= $free) ? 0.0 : (float)setting('ship_fee');
    $t = ['items' => $items, 'sub' => $sub, 'ship' => $ship, 'free' => $free, 'left' => max(0, round($free - $sub, 2)), 'off' => 0.0, 'coupon' => null, 'wallet' => [], 'note' => $note];
    if (uid() && $items) {
        $best = null;
        foreach (wallet() as $w) {
            $w['save'] = coupon_saves($w, $sub, $ship); $w['ok'] = $sub >= $w['min_sub'] && $w['save'] > 0; $t['wallet'][(int)$w['id']] = $w;
            if ($w['ok'] && (!$best || $w['save'] > $best['save'])) $best = $w;
        }
        // Best coupon is picked for you unless you chose one yourself (or chose none: -1).
        $want = (int)($_SESSION['coupon'] ?? 0);
        $use = $want === -1 ? null : ($want && !empty($t['wallet'][$want]['ok']) ? $t['wallet'][$want] : $best);
        if ($use) { $t['coupon'] = $use; $t['off'] = $use['save']; }
    }
    $t['total'] = round($sub + $ship - $t['off'], 2);
    return $t;
}

// ---------- Coupons ----------
function wallet() { return rows('SELECT u.id, u.expires_at, c.label, c.kind, c.value, c.min_sub FROM user_coupons u JOIN coupons c ON c.id=u.coupon_id WHERE u.user_id=? AND u.used_at IS NULL AND u.expires_at>? ORDER BY u.expires_at', 'is', [uid(), date('Y-m-d H:i:s')]); }
function coupon_saves($c, $sub, $ship) {
    if ($c['kind'] === 'ship') return round($ship, 2);
    $v = $c['kind'] === 'pct' ? $sub * $c['value'] / 100 : (float)$c['value'];
    return round(min($v, $sub), 2);
}
function give_coupon($cid, $days, $key = null) {
    return run('INSERT IGNORE INTO user_coupons (user_id, coupon_id, claim_key, expires_at) VALUES (?,?,?,?)', 'iiss', [uid(), $cid, $key, date('Y-m-d H:i:s', strtotime('+' . max(1, (int)$days) . ' days'))]) > 0;
}
function collectible() {
    if (setting('coupons_on') !== '1') return [];
    $have = uid() ? array_column(rows('SELECT coupon_id FROM user_coupons WHERE user_id=? AND claim_key IS NOT NULL', 'i', [uid()]), 'coupon_id') : [];
    $o = [];
    foreach (rows("SELECT * FROM coupons WHERE source='collect' AND active=1 ORDER BY id LIMIT 6") as $c) { $c['have'] = in_array($c['id'], $have); $o[] = $c; }
    return $o;
}
function ticket_html($c) {
    $big = $c['kind'] === 'ship' ? 'Free' : ($c['kind'] === 'pct' ? (float)$c['value'] . '%' : '$' . (float)$c['value']);
    return '<div class="ticket"><div class="tb"><b>' . e($big) . '</b><span>' . ($c['kind'] === 'ship' ? 'shipping' : 'off') . '</span></div><div class="tt"><strong>' . ($c['min_sub'] > 0 ? 'Orders over ' . e('$' . (float)$c['min_sub']) : 'Any order') . '</strong><small>';
}

// ---------- Watchlists ----------
function default_list() {
    $l = row('SELECT id FROM lists WHERE user_id=? ORDER BY id LIMIT 1', 'i', [uid()]);
    if ($l) return (int)$l['id'];
    run('INSERT INTO lists (user_id, name) VALUES (?,?)', 'is', [uid(), 'Watchlist']);
    return (int)(row('SELECT id FROM lists WHERE user_id=? ORDER BY id LIMIT 1', 'i', [uid()])['id'] ?? 0);
}
function saved_ids($fresh = false) {
    static $s = null;
    if ($s === null || $fresh) $s = uid() ? array_map('intval', array_column(rows('SELECT DISTINCT i.product_id FROM list_items i JOIN lists l ON l.id=i.list_id WHERE l.user_id=?', 'i', [uid()]), 'product_id')) : array_map('intval', array_keys($_SESSION['saved'] ?? []));
    return $s;
}
function is_saved($id) { return in_array((int)$id, saved_ids(), true); }
function toggle_save($id) {
    $p = row('SELECT ID, Price FROM products WHERE ID=?', 'i', [$id]);
    if (!$p) return null;
    $on = !is_saved($id);
    if (uid()) {
        if ($on) run('INSERT IGNORE INTO list_items (list_id, product_id, price_at) VALUES (?,?,?)', 'iid', [default_list(), $id, $p['Price']]);
        else run('DELETE i FROM list_items i JOIN lists l ON l.id=i.list_id WHERE l.user_id=? AND i.product_id=?', 'ii', [uid(), $id]);
    } elseif ($on) { if (count($_SESSION['saved'] ?? []) < 200) $_SESSION['saved'][$id] = $p['Price']; }
    else unset($_SESSION['saved'][$id]);
    saved_ids(true);
    return $on;
}
// Called right after signing in or registering: guest saves move into the account.
function sign_in($id, $name) {
    $saved = $_SESSION['saved'] ?? [];
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$id; $_SESSION['username'] = $name; unset($_SESSION['saved'], $_SESSION['coupon']);
    if ($saved) { $l = default_list(); foreach ($saved as $pid => $price) run('INSERT IGNORE INTO list_items (list_id, product_id, price_at) VALUES (?,?,?)', 'iid', [$l, (int)$pid, $price]); }
}

// ---------- Daily Drop ----------
// Plays, streaks and prizes are kept on the server, so they can't be reset or faked in the browser.
const DROP_BONUS = 3;
function drop_state() {
    if (!uid()) return null;
    run('INSERT IGNORE INTO drop_state (user_id) VALUES (?)', 'i', [uid()]);
    run('INSERT IGNORE INTO drop_days (user_id, day) VALUES (?,?)', 'is', [uid(), date('Y-m-d')]);
    $s = row('SELECT * FROM drop_state WHERE user_id=?', 'i', [uid()]); $d = row('SELECT * FROM drop_days WHERE user_id=? AND day=?', 'is', [uid(), date('Y-m-d')]);
    $alive = in_array($s['last_day'], [date('Y-m-d'), date('Y-m-d', strtotime('yesterday'))], true);
    return ['streak' => $alive ? (int)$s['streak'] : 0, 'agreed' => (int)$s['agreed'], 'plays' => (int)$d['plays'], 'bonus' => DROP_BONUS - (int)$d['bonus']];
}
function drop_prizes() { return rows("SELECT * FROM coupons WHERE source='drop' AND active=1 AND weight>0 ORDER BY weight DESC, id"); }
function drop_play() {
    $s = drop_state(); $prizes = drop_prizes();
    if (!$s || !$s['agreed'] || !$prizes || setting('drop_on') !== '1') return null;
    $today = date('Y-m-d'); $yest = date('Y-m-d', strtotime('yesterday'));
    if (run('UPDATE drop_days SET plays=plays-1 WHERE user_id=? AND day=? AND plays>0', 'is', [uid(), $today]) !== 1) return null;
    $r = random_int(1, array_sum(array_column($prizes, 'weight'))); $win = $prizes[0];
    foreach ($prizes as $p) { $r -= (int)$p['weight']; if ($r <= 0) { $win = $p; break; } }
    give_coupon((int)$win['id'], (int)$win['days']);
    $week = false;
    if (run('UPDATE drop_state SET streak=IF(last_day=?, streak+1, 1), last_day=? WHERE user_id=? AND (last_day IS NULL OR last_day<>?)', 'ssis', [$yest, $today, uid(), $today]) === 1) {
        $week = drop_state()['streak'] % 7 === 0;
        if ($week) run('UPDATE drop_days SET plays=plays+1 WHERE user_id=? AND day=?', 'is', [uid(), $today]);
    }
    return ['prize' => $win, 'week' => $week];
}

// ---------- Photo uploads (reviews and products) ----------
// Every upload is re-drawn as a fresh image, so nothing else can hide inside the file.
function save_photo($f, $max = 1400) {
    if (!is_array($f) || ($f['error'] ?? 4) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > 8 * 1048576 || !function_exists('imagecreatetruecolor')) return '';
    $i = @getimagesize($f['tmp_name']);
    if (!$i || $i[0] * $i[1] > 30000000) return '';
    $mk = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'][$i[2]] ?? '';
    if (!$mk || !function_exists($mk) || !($src = @$mk($f['tmp_name']))) return '';
    if ($i[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) { $o = @exif_read_data($f['tmp_name'])['Orientation'] ?? 1; $deg = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0; if ($deg) $src = imagerotate($src, $deg, 0); }
    $w = imagesx($src); $h = imagesy($src); $k = min(1, $max / max($w, $h)); $nw = max(1, (int)($w * $k)); $nh = max(1, (int)($h * $k));
    $dst = imagecreatetruecolor($nw, $nh); imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    if (!is_dir(__DIR__ . '/uploads')) @mkdir(__DIR__ . '/uploads', 0755);
    $name = 'uploads/' . bin2hex(random_bytes(10)) . '.jpg';
    return imagejpeg($dst, __DIR__ . '/' . $name, 84) ? $name : '';
}
