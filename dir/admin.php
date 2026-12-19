<?php /* build 8 */
require 'db-connect.php';
$msg = ''; $bad = false; $plain = true;
if (isset($_POST['admin_pw'])) {
    if (!csrf_ok()) $msg = 'Your session expired. Try again.';
    elseif (too_many_tries()) $msg = 'Too many tries. Wait 15 minutes, then try again.';
    elseif (is_string($_POST['admin_pw']) && hash_equals(ADMIN_PASSWORD, $_POST['admin_pw'])) { session_regenerate_id(true); $_SESSION['admin'] = true; go('admin.php'); }
    else { count_try(); $msg = 'Wrong admin password.'; }
}
if (empty($_SESSION['admin'])) {
    $title = 'Admin – Pyne'; include 'header.php'; ?>
<div class="page thin"><h1>Admin sign in</h1><?php if ($msg): ?><p class="flash err" role="alert"><?= e($msg) ?></p><?php endif; ?>
<form method="post" class="form"><?= csrf_field() ?><label>Admin password <input type="password" name="admin_pw" autocomplete="current-password" required></label><button class="btn big">Sign in</button></form></div>
<?php include 'footer.php'; exit; }

const STATUSES = ['pending', 'packed', 'shipped', 'delivered', 'cancelled'];
$tab = get('tab', 12) ?: 'orders';
function say($tab, $m, $extra = '') { $_SESSION['flash'] = $m; go('admin.php?tab=' . $tab . $extra); }
// "Color: Forest #1d5a50 uploads/x.jpg | Cream #eef0ec" on each line becomes picker options, and back again.
function parse_options($t) {
    $out = [];
    foreach (preg_split('/[\r\n]+/', $t) as $line) {
        if (strpos($line, ':') === false) continue;
        [$n, $vs] = explode(':', $line, 2); $vals = [];
        foreach (explode('|', $vs) as $v) {
            $o = []; $words = [];
            foreach (preg_split('/\s+/', trim($v), -1, PREG_SPLIT_NO_EMPTY) as $w) { if (preg_match('/^#[0-9a-f]{3,8}$/i', $w)) $o['hex'] = $w; elseif (ok_img($w)) $o['img'] = $w; else $words[] = $w; }
            $l = str_replace([',', ':'], '', implode(' ', $words)); if ($l !== '') $vals[] = ['label' => mb_substr($l, 0, 40)] + $o;
        }
        $n = trim(str_replace([',', '[', ']'], '', $n)); if ($n !== '' && $vals) $out[] = ['name' => mb_substr($n, 0, 30), 'values' => $vals];
    }
    return $out ? json_encode($out, JSON_UNESCAPED_UNICODE) : '';
}
function show_options($p) { return implode("\n", array_map(function ($o) { return $o['name'] . ': ' . implode(' | ', array_map(function ($v) { return trim($v['label'] . ' ' . ($v['hex'] ?? '') . ' ' . ($v['img'] ?? '')); }, $o['values'])); }, options($p))); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do'])) {
    $do = post('do', 20); $id = (int)($_POST['id'] ?? 0);
    if (!csrf_ok()) say($tab, 'Your session expired. Try again.');
    if ($do === 'order') {
        $st = post('status', 20); $was = row('SELECT status FROM orders WHERE id=?', 'i', [$id]);
        if ($was && in_array($st, STATUSES, true)) {
            run('UPDATE orders SET status=?, tracking=? WHERE id=?', 'ssi', [$st, post('tracking', 120), $id]);
            if ($st === 'cancelled' && $was['status'] !== 'cancelled') {   // give back the coupon and the stock
                run('UPDATE user_coupons SET used_at=NULL, order_id=NULL WHERE order_id=?', 'i', [$id]);
                foreach (rows('SELECT product_id, qty FROM order_items WHERE order_id=?', 'i', [$id]) as $l) run('UPDATE products SET Stock=Stock+? WHERE ID=? AND Stock IS NOT NULL', 'ii', [(int)$l['qty'], (int)$l['product_id']]);
            }
        }
        say('orders', "Order #$id saved.");
    }
    if ($do === 'save') {
        $name = post('name', 255); $price = round((float)post('price'), 2);
        if ($name === '' || $price <= 0) say('products', 'Not saved. A product needs a name and a price.');
        $img = post('image', 500); $gal = array_filter(array_map('trim', preg_split('/[\r\n]+/', post('gallery', 4000))));
        foreach ((array)($_FILES['photos']['tmp_name'] ?? []) as $i => $tmp) if ($tmp !== '') { $u = save_photo(['tmp_name' => $tmp, 'error' => $_FILES['photos']['error'][$i], 'size' => $_FILES['photos']['size'][$i]]); if ($u) { if ($img === '') $img = $u; else $gal[] = $u; } else $bad = true; }
        $int = function ($k) { return post($k) === '' ? null : max(0, (int)post($k)); }; $url = post('supplier', 500);
        $set = ['Name' => $name, 'Price' => $price, 'Description' => post('description', 5000), 'Image_URL' => $img, 'Category' => post('category', 100), 'Market_Price' => max(0, (float)post('market')), 'Gallery' => implode("\n", $gal), 'Options' => parse_options(post('options', 4000)), 'Cond' => post('cond', 40) ?: 'New',
            'Brand' => post('brand', 80), 'SKU' => post('sku', 60), 'Subcat' => post('subcat', 80), 'Features' => post('features', 3000), 'Specs' => post('specs', 5000), 'In_Box' => post('inbox', 2000), 'Size_Chart' => post('sizes', 3000), 'Stock' => $int('stock'), 'Ship_Min' => (int)$int('ship_min'), 'Ship_Max' => (int)$int('ship_max'),
            'Ships_From' => post('from', 80), 'Warranty' => post('warranty', 300), 'Return_Note' => post('retnote', 300), 'Safety' => post('safety', 500), 'Cost' => post('cost') === '' ? null : max(0, (float)post('cost')), 'Supplier_URL' => preg_match('#^https?://#i', $url) ? $url : '', 'Demo' => 0];
        $t = ''; foreach ($set as $x) $t .= is_int($x) ? 'i' : (is_float($x) ? 'd' : 's');
        if ($id) $ok = run('UPDATE products SET ' . implode('=?,', array_keys($set)) . '=? WHERE ID=?', $t . 'i', array_merge(array_values($set), [$id])) >= 0;
        else { $ok = run('INSERT INTO products (' . implode(',', array_keys($set)) . ') VALUES (' . implode(',', array_fill(0, count($set), '?')) . ')', $t, array_values($set)) > 0; $id = (int)(row('SELECT LAST_INSERT_ID() id')['id'] ?? 0); }
        if (!$ok) say('products', 'Not saved. Something in the form didn’t fit. Check the longest fields and try again.');
        say('products', $bad ? 'Saved, but a photo didn’t work. Use JPG, PNG or WebP under 8 MB.' : 'Product saved.', '&edit=' . $id);
    }
    if ($do === 'delete') { run('DELETE FROM products WHERE ID=?', 'i', [$id]); run('DELETE FROM list_items WHERE product_id=?', 'i', [$id]); say('products', 'Product deleted.'); }
    if ($do === 'import') {
        $data = []; @set_time_limit(120);
        foreach ((array)($_FILES['json']['tmp_name'] ?? []) as $f) {
            $d = is_uploaded_file($f) ? json_decode(file_get_contents($f), true) : null;
            if (!is_array($d)) say('products', 'Nothing imported. One of those files isn’t valid JSON, or it was too big to upload.');
            $data = array_merge($data, array_values($d));
        }
        $n = 0; $up = 0; $chg = 0; $skip = 0; $fill = isset($_POST['fill']);
        // Accepts text, a list, or a {"Material": "Steel"} style object and turns it into one entry per line.
        $txt = function ($v, $max = 3000) {
            if (is_array($v)) { $o = []; foreach ($v as $k => $x) if (is_scalar($x) && trim((string)$x) !== '') $o[] = (is_int($k) ? '' : $k . ': ') . trim((string)$x); $v = implode("\n", $o); }
            return is_scalar($v) ? mb_substr(trim((string)$v), 0, $max) : '';
        };
        foreach ($data as $r) {
            if (!is_array($r)) continue;
            $name = $txt($r['title'] ?? '', 255); $price = round((float)($r['price'] ?? 0), 2); $sku = $txt($r['sku'] ?? '', 60);
            $stock = isset($r['stock']) && is_numeric($r['stock']) ? max(0, (int)$r['stock']) : null;
            $old = $sku !== '' ? row('SELECT * FROM products WHERE SKU=? AND Demo=0', 's', [$sku]) : null;
            if (!empty($r['update'])) {   // a recheck from Pyne Finder: only price, cost, stock and delivery days change
                if (!$old) { $skip++; continue; }
                run('UPDATE products SET Price=?, Cost=?, Stock=?, Ship_Min=?, Ship_Max=? WHERE ID=?', 'ddiiii', [$price > 0 ? $price : (float)$old['Price'], (float)($r['scraped_price'] ?? $old['Cost']), $stock, (int)($r['delivery_days_min'] ?? $old['Ship_Min']), (int)($r['delivery_days_max'] ?? $old['Ship_Max']), (int)$old['ID']]); $chg++; continue;
            }
            if ($name === '' || $price <= 0) { $skip++; continue; }
            $opts = [];
            foreach (is_array($r['options'] ?? null) ? $r['options'] : [] as $g) {
                if (!is_array($g) || !is_array($g['values'] ?? null)) continue;
                $vals = [];
                foreach (array_slice($g['values'], 0, 60) as $v) {
                    $l = $txt(is_array($v) ? ($v['label'] ?? '') : $v, 40); if ($l === '') continue;
                    $x = ['label' => $l]; if (is_array($v) && is_string($v['img'] ?? null) && ok_img($v['img'])) $x['img'] = ok_img($v['img']);
                    if (is_array($v) && is_string($v['hex'] ?? null) && preg_match('/^#[0-9a-f]{6}$/i', $v['hex'])) $x['hex'] = $v['hex'];
                    $vals[] = $x;
                }
                if ($vals) $opts[] = ['name' => $txt($g['name'] ?? '', 40) ?: 'Style', 'values' => $vals];
            }
            $sp = $r['specs'] ?? []; $imgs = array_values(array_filter(array_map(function ($u) { return is_string($u) ? ok_img($u) : ''; }, array_merge([$r['image_url'] ?? ''], is_array($r['images'] ?? null) ? $r['images'] : []))));
            $src = $txt($r['source_url'] ?? '', 500); $cost = (float)($r['scraped_price'] ?? 0);
            $set = ['Description' => $txt($r['description'] ?? '', 5000), 'Image_URL' => $imgs[0] ?? '', 'Category' => $txt($r['category'] ?? '', 100), 'Cond' => $txt($r['condition'] ?? '', 40) ?: 'New', 'Gallery' => implode("\n", array_slice($imgs, 1, 8)), 'Brand' => $txt($r['brand'] ?? '', 80), 'SKU' => $sku, 'Options' => $opts ? json_encode($opts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '', 'Subcat' => $txt($r['subcategory'] ?? '', 80),
                'Features' => $txt($r['features'] ?? ''), 'Specs' => $txt($sp, 5000), 'In_Box' => $txt($r['in_the_box'] ?? ''), 'Ships_From' => $txt($r['ships_from'] ?? '', 80), 'Warranty' => $txt($r['warranty'] ?? '', 300), 'Safety' => $txt($r['safety'] ?? '', 500), 'Supplier_URL' => preg_match('#^https?://#i', $src) ? $src : ''];
            if ($old = $old ?: row('SELECT * FROM products WHERE Name=? AND Demo=0', 's', [$name])) {
                if (!$fill) { $skip++; continue; }
                $set = array_filter($set, function ($v, $k) use ($old) { return $v !== '' && trim((string)($old[$k] ?? '')) === ''; }, ARRAY_FILTER_USE_BOTH);   // only fills in blanks
                if ($set && run('UPDATE products SET ' . implode('=?,', array_keys($set)) . '=? WHERE ID=?', str_repeat('s', count($set)) . 'i', array_merge(array_values($set), [(int)$old['ID']])) > 0) $up++;
                continue;
            }
            $set += ['Name' => $name, 'Price' => $price, 'Market_Price' => (float)($r['regular_market_price'] ?? 0), 'Cost' => $cost > 0 ? $cost : null, 'Stock' => $stock, 'Ship_Min' => max(0, (int)($r['delivery_days_min'] ?? 0)), 'Ship_Max' => max(0, (int)($r['delivery_days_max'] ?? 0))];
            $t = ''; foreach ($set as $x) $t .= is_int($x) ? 'i' : (is_float($x) ? 'd' : 's');
            if (run('INSERT INTO products (' . implode(',', array_keys($set)) . ') VALUES (' . implode(',', array_fill(0, count($set), '?')) . ')', $t, array_values($set)) > 0) $n++;
        }
        say('products', "Imported $n new product" . ($n === 1 ? '' : 's') . '.' . ($chg ? " Updated $chg." : '') . ($up ? " Filled in blanks on $up." : '') . ($skip ? " Skipped $skip already here or missing a name or price." : ''));
    }
    if ($do === 'answer') { $x = post('answer', 2000); run('UPDATE questions SET answer=? WHERE id=?', 'si', [$x === '' ? null : $x, $id]); say('questions', $x === '' ? 'Answer removed.' : 'Answer posted.'); }
    if ($do === 'delq') { run('DELETE FROM questions WHERE id=?', 'i', [$id]); say('questions', 'Question deleted.'); }
    if ($do === 'delreview') { run('DELETE FROM reviews WHERE id=?', 'i', [$id]); say('reviews', 'Review deleted.'); }
    if ($do === 'coupon') {
        $k = post('kind', 5); $src = post('source', 10);
        if (post('label') === '' || !in_array($k, ['pct', 'amt', 'ship'], true) || !in_array($src, ['collect', 'drop'], true) || ($k !== 'ship' && (float)post('value') <= 0) || ($k === 'pct' && (float)post('value') > 100)) say('coupons', 'Not added. Check the label and amount.');
        run('INSERT INTO coupons (label,kind,value,min_sub,days,source,weight) VALUES (?,?,?,?,?,?,?)', 'ssddisi', [post('label', 80), $k, (float)post('value'), max(0, (float)post('min')), max(1, (int)post('days')), $src, max(0, (int)post('weight'))]); say('coupons', 'Coupon added.');
    }
    if ($do === 'toggle') { run('UPDATE coupons SET active=1-active WHERE id=?', 'i', [$id]); say('coupons', 'Coupon updated. People who already have it can still use it.'); }
    if ($do === 'settings') {
        foreach (['announce' => 160, 'delivery' => 160, 'email' => 190, 'company' => 80] as $k => $m) set_setting($k, post($k, $m));
        foreach (['free_ship', 'ship_fee'] as $k) set_setting($k, (string)max(0, (float)post($k)));
        set_setting('return_days', (string)max(0, (int)post('return_days'))); set_setting('snow', in_array(post('snow'), ['auto', 'on', 'off'], true) ? post('snow') : 'auto');
        foreach (['drop_on', 'coupons_on'] as $k) set_setting($k, isset($_POST[$k]) ? '1' : '0');
        say('settings', 'Settings saved.');
    }
    if ($do === 'undemo') { run('DELETE i FROM list_items i JOIN products p ON p.ID=i.product_id WHERE p.Demo=1'); run('DELETE FROM products WHERE Demo=1'); set_setting('demo_loaded', 'removed'); say('settings', 'Sample products removed.'); }
    if ($do === 'demo') { set_setting('demo_loaded', '1'); say('settings', max(0, load_demo()) . ' sample products added.'); }
}
$msg = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
$title = 'Admin – Pyne'; include 'header.php';
$tabs = ['orders' => 'Orders', 'products' => 'Products', 'questions' => 'Questions', 'reviews' => 'Reviews', 'coupons' => 'Coupons', 'settings' => 'Settings'];
?>
<div class="page wide adm"><div class="sh"><h1>Admin</h1><form method="post" action="logout.php"><?= csrf_field() ?><button class="lnk">Sign out</button></form></div>
<div class="listbar"><nav aria-label="Admin sections"><?php $waiting = (int)row('SELECT COUNT(*) n FROM questions WHERE answer IS NULL')['n']; foreach ($tabs as $k => $v): ?><a href="admin.php?tab=<?= $k ?>"<?= $k === $tab ? ' aria-current="true"' : '' ?>><?= $v ?><?= $k === 'questions' && $waiting ? ' <em>' . $waiting . '</em>' : '' ?></a><?php endforeach; ?></nav></div>
<?php if ($msg): ?><p class="flash ok" role="status"><?= e($msg) ?></p><?php endif; ?>

<?php if ($tab === 'orders'): $os = rows('SELECT o.*, u.username, u.email FROM orders o LEFT JOIN users u ON u.id=o.user_id ORDER BY o.id DESC LIMIT 100'); ?>
<?php if (!$os): ?><p class="hint">No orders yet. They’ll show up here as soon as someone checks out.</p><?php endif; ?>
<?php foreach ($os as $o): ?><section class="order"><header><div><b>Order #<?= (int)$o['id'] ?></b><span><?= date('M j, g:i a', strtotime($o['created_at'])) ?></span></div><b><?= money($o['total']) ?></b></header>
<div class="oadm"><div><?php foreach (rows('SELECT i.*, p.Supplier_URL, p.SKU FROM order_items i LEFT JOIN products p ON p.ID=i.product_id WHERE i.order_id=?', 'i', [(int)$o['id']]) as $l): ?><p><?= (int)$l['qty'] ?> × <?= e($l['name']) ?><?= $l['opt'] ? ' <small>(' . e($l['opt']) . ')</small>' : '' ?><?= !empty($l['Supplier_URL']) ? '<br><a class="lnk" href="' . e($l['Supplier_URL']) . '" target="_blank" rel="noopener noreferrer">Open supplier page</a>' : '' ?></p><?php endforeach; ?></div>
<address><?= e($o['ship_name']) ?><br><?= e($o['ship_address']) ?><br><?= e($o['ship_city']) ?>, <?= e($o['ship_state']) ?> <?= e($o['ship_zip']) ?><br><small><?= e(($o['username'] ?? 'Former member') . ', ' . ($o['email'] ?? '')) ?></small></address>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="do" value="order"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><label>Status <select name="status"><?php foreach (STATUSES as $s): ?><option<?= $s === $o['status'] ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></label><label>Tracking <input name="tracking" maxlength="120" value="<?= e($o['tracking']) ?>"></label><button class="btn">Save</button></form></div></section><?php endforeach; ?>

<?php elseif ($tab === 'products'): $ed = (int)get('edit') ? row('SELECT * FROM products WHERE ID=?', 'i', [(int)get('edit')]) : null; $pq = get('pq', 80); $like = '%' . addcslashes($pq, '%_\\') . '%'; $tot = (int)(row('SELECT COUNT(*) n FROM products WHERE Name LIKE ? OR SKU LIKE ?', 'ss', [$like, $like])['n'] ?? 0); $pages = max(1, (int)ceil($tot / 50)); $pg = min($pages, max(1, (int)get('pg')));
$list = rows('SELECT * FROM products WHERE Name LIKE ? OR SKU LIKE ? ORDER BY Demo, ID DESC LIMIT 50 OFFSET ' . (($pg - 1) * 50), 'ss', [$like, $like]); $to = function ($n) use ($pq) { return 'admin.php?' . e(http_build_query(['tab' => 'products', 'pq' => $pq, 'pg' => $n])); }; ?>
<div class="two flip"><div><h2><?= number_format($tot) ?> products</h2><form class="form" style="margin-bottom:10px"><input type="hidden" name="tab" value="products"><label>Find a product <input type="search" name="pq" value="<?= e($pq) ?>" placeholder="Name or item number"></label></form><ul class="lines mini"><?php foreach ($list as $p): ?><li><a class="lt" href="product.php?id=<?= (int)$p['ID'] ?>"><?= img(main_img($p)) ?></a><div class="li"><a href="admin.php?tab=products&amp;edit=<?= (int)$p['ID'] ?>"><?= e($p['Name']) ?></a><small><?= e($p['Category']) ?>, <?= money($p['Price']) ?><?= stock($p) !== null ? ', ' . stock($p) . ' in stock' : '' ?><?= (float)($p['Cost'] ?? 0) > 0 ? ', ' . money($p['Price'] - $p['Cost']) . ' over cost' : '' ?><?= (int)$p['Demo'] ? ', sample' : '' ?><?php $miss = array_keys(array_filter(['photo' => !ok_img($p['Image_URL']), 'category' => !$p['Category'], 'description' => !$p['Description'], 'specs' => !$p['Specs'], 'delivery time' => !$p['Ship_Max']])); if ($miss && !(int)$p['Demo']) echo '<br><span class="low">Missing: ' . implode(', ', $miss) . '</span>'; ?></small></div><form method="post" data-confirm="Delete this product?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$p['ID'] ?>"><button class="lnk" aria-label="Delete <?= e($p['Name']) ?>">Delete</button></form></li><?php endforeach; ?></ul><?php if ($pages > 1): ?><p><?php if ($pg > 1): ?><a href="<?= $to($pg - 1) ?>">Previous</a> <?php endif; ?>Page <?= $pg ?> of <?= $pages ?><?php if ($pg < $pages): ?> <a href="<?= $to($pg + 1) ?>">Next</a><?php endif; ?></p><?php endif; ?></div>
<div><form method="post" action="admin.php?tab=products" enctype="multipart/form-data" class="form panel"><?= csrf_field() ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= (int)($ed['ID'] ?? 0) ?>"><h2><?= $ed ? 'Edit product' : 'Add a product' ?></h2>
<label>Name <input name="name" maxlength="255" value="<?= e($ed['Name'] ?? '') ?>" required></label>
<div class="f2"><label>Your price ($) <input type="number" step="0.01" min="0.01" name="price" value="<?= e($ed['Price'] ?? '') ?>" required></label><label>Usual price ($) <input type="number" step="0.01" min="0" name="market" value="<?= e($ed['Market_Price'] ?? '') ?>"></label></div>
<div class="f2"><label>Category <input name="category" list="cl" maxlength="100" value="<?= e($ed['Category'] ?? '') ?>"><datalist id="cl"><?php foreach (categories() as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist></label><label>Condition <select name="cond"><?php foreach (array_unique(array_filter([$ed['Cond'] ?? '', 'New', 'Open box', 'Refurbished', 'Used, like new', 'Used, good'])) as $c): ?><option<?= $c === ($ed['Cond'] ?? 'New') ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></label></div>
<label>Description <textarea name="description" rows="4"><?= e($ed['Description'] ?? '') ?></textarea></label>
<label>Upload photos <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple></label>
<label>Main photo link <input name="image" maxlength="500" value="<?= e($ed['Image_URL'] ?? '') ?>"><small>Leave blank to use the first photo you upload.</small></label>
<label>More photo links, one per line <textarea name="gallery" rows="2"><?= e($ed['Gallery'] ?? '') ?></textarea></label>
<label>Options, one kind per line <textarea name="options" rows="3" placeholder="Color: Forest #1d5a50 | Cream #eef0ec&#10;Size: S | M | L"><?= e($ed ? show_options($ed) : '') ?></textarea><small>Add a color code or a photo link after a name to show it as a swatch or picture.</small></label>
<details open><summary>Product details</summary><div class="form"><div class="f2"><label>Brand <input name="brand" maxlength="80" value="<?= e($ed['Brand'] ?? '') ?>"></label><label>Item number <input name="sku" maxlength="60" value="<?= e($ed['SKU'] ?? '') ?>"></label></div><label>Subcategory <input name="subcat" maxlength="80" value="<?= e($ed['Subcat'] ?? '') ?>" placeholder="Audio"></label><label>Key points, one per line <textarea name="features" rows="3"><?= e($ed['Features'] ?? '') ?></textarea></label><label>Specs, one per line <textarea name="specs" rows="6" placeholder="Material: Stainless steel&#10;Weight: 1.2 lb&#10;Dimensions: 10 x 3 x 3 in"><?= e($ed['Specs'] ?? '') ?></textarea></label><label>What’s in the box, one per line <textarea name="inbox" rows="2"><?= e($ed['In_Box'] ?? '') ?></textarea></label><label>Size chart, one row per line <textarea name="sizes" rows="3" placeholder="Size,Chest (in),Length (in)&#10;S,34 to 36,27&#10;M,38 to 40,28"><?= e($ed['Size_Chart'] ?? '') ?></textarea><small>First line is the column names. Separate columns with commas.</small></label><label>Safety or age warning <textarea name="safety" rows="2"><?= e($ed['Safety'] ?? '') ?></textarea></label><label>Warranty <input name="warranty" maxlength="300" value="<?= e($ed['Warranty'] ?? '') ?>"></label></div></details><details open><summary>Stock and delivery</summary><div class="form"><div class="f2"><label>Stock <input type="number" min="0" step="1" name="stock" value="<?= e($ed['Stock'] ?? '') ?>"><small>Blank means you don’t track it.</small></label><label>Ships from <input name="from" maxlength="80" value="<?= e($ed['Ships_From'] ?? '') ?>"></label></div><div class="f2"><label>Delivery, fewest business days <input type="number" min="0" step="1" name="ship_min" value="<?= e($ed['Ship_Min'] ?? '') ?>"></label><label>Delivery, most business days <input type="number" min="0" step="1" name="ship_max" value="<?= e($ed['Ship_Max'] ?? '') ?>"></label></div><label>Return note <input name="retnote" maxlength="300" value="<?= e($ed['Return_Note'] ?? '') ?>" placeholder="Must be unopened"></label></div></details><details open><summary>Private, never shown to shoppers</summary><div class="form"><label>What you pay ($) <input type="number" min="0" step="0.01" name="cost" value="<?= e($ed['Cost'] ?? '') ?>"></label><label>Supplier link <input name="supplier" maxlength="500" value="<?= e($ed['Supplier_URL'] ?? '') ?>"></label></div></details><button class="btn big">Save product</button><?php if ($ed): ?><a class="lnk" href="admin.php?tab=products">Add a new one instead</a><?php endif; ?></form>
<form method="post" enctype="multipart/form-data" class="form panel"><?= csrf_field() ?><input type="hidden" name="do" value="import"><h2>Import from Pyne Finder</h2><label>Product files <input type="file" name="json[]" multiple accept=".json,application/json" required></label><p class="hint">Your cost and the supplier link are saved, but only this admin page shows them. Update files change price, stock and delivery days on products you already have.</p><label class="ck"><input type="checkbox" name="fill"> <span>Also fill in blanks on products I already have</span></label><button class="btn">Import products</button></form></div></div>

<?php elseif ($tab === 'questions'): $qs = rows('SELECT q.*, p.Name, u.username FROM questions q LEFT JOIN products p ON p.ID=q.product_id LEFT JOIN users u ON u.id=q.user_id ORDER BY q.answer IS NOT NULL, q.id DESC LIMIT 100'); ?>
<?php if (!$qs): ?><p class="hint">No questions yet. Shoppers can ask from any product page.</p><?php endif; ?>
<?php foreach ($qs as $x): ?><article class="rev"><p><b><?= e($x['body']) ?></b></p><p class="by"><?= e($x['username'] ?? 'Former member') ?> on <a href="product.php?id=<?= (int)$x['product_id'] ?>#questions"><?= e($x['Name'] ?? 'a removed product') ?></a></p><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><label><span class="vh">Answer</span><textarea name="answer" rows="2" maxlength="2000" placeholder="Your answer shows on the product page"><?= e($x['answer'] ?? '') ?></textarea></label><div class="acts2"><button class="btn" name="do" value="answer">Post answer</button><button class="lnk" name="do" value="delq">Delete question</button></div></form></article><?php endforeach; ?>

<?php elseif ($tab === 'reviews'): $rs = rows('SELECT r.*, p.Name, u.username FROM reviews r LEFT JOIN products p ON p.ID=r.product_id LEFT JOIN users u ON u.id=r.user_id ORDER BY r.id DESC LIMIT 100'); ?>
<?php if (!$rs): ?><p class="hint">No reviews yet. Buyers can write one after you mark their order as shipped.</p><?php endif; ?>
<?php foreach ($rs as $r): ?><article class="rev"><header><?= stars($r['rating']) ?><b><?= e($r['title'] ?: 'No title') ?></b></header><p class="by"><?= e($r['username'] ?? 'Former member') ?> on <?= e($r['Name'] ?? 'a removed product') ?></p><p><?= nl2br(e($r['body'])) ?></p><?php if ($r['photo']): ?><span class="rp"><?= img($r['photo']) ?></span><?php endif; ?><form method="post" data-confirm="Delete this review?"><?= csrf_field() ?><input type="hidden" name="do" value="delreview"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="lnk">Delete</button></form></article><?php endforeach; ?>

<?php elseif ($tab === 'coupons'): ?>
<div class="two flip"><div><?php foreach (['collect' => 'Coupons shoppers collect', 'drop' => 'Daily Drop prizes'] as $src => $h): $cs = rows('SELECT * FROM coupons WHERE source=? ORDER BY active DESC, weight DESC, id', 's', [$src]); $sum = max(1, array_sum(array_map(function ($c) { return $c['active'] ? $c['weight'] : 0; }, $cs))); ?><h2><?= $h ?></h2><table class="tbl"><thead><tr><th>Label</th><th>Minimum</th><th>Good for</th><?= $src === 'drop' ? '<th>Odds</th>' : '' ?><th></th></tr></thead><tbody><?php foreach ($cs as $c): ?><tr<?= $c['active'] ? '' : ' class="offr"' ?>><td><?= e($c['label']) ?></td><td><?= money($c['min_sub']) ?></td><td><?= (int)$c['days'] ?> days</td><?= $src === 'drop' ? '<td>' . ($c['active'] ? round($c['weight'] / $sum * 100, 1) . '%' : 'Off') . '</td>' : '' ?><td><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="lnk"><?= $c['active'] ? 'Turn off' : 'Turn on' ?></button></form></td></tr><?php endforeach; ?></tbody></table><?php endforeach; ?></div>
<form method="post" class="form panel"><?= csrf_field() ?><input type="hidden" name="do" value="coupon"><h2>Add a coupon</h2><label>Label shoppers see <input name="label" maxlength="80" placeholder="10% off orders $30+" required></label>
<div class="f2"><label>Type <select name="kind"><option value="pct">Percent off</option><option value="amt">Dollars off</option><option value="ship">Free shipping</option></select></label><label>Amount <input type="number" step="0.01" min="0" name="value" value="5"></label></div><div class="f2"><label>Minimum order ($) <input type="number" step="0.01" min="0" name="min" value="20"></label><label>Good for (days) <input type="number" min="1" name="days" value="30"></label></div>
<div class="f2"><label>Where <select name="source"><option value="collect">Collect on the site</option><option value="drop">Daily Drop prize</option></select></label><label>Drop weight <input type="number" min="0" name="weight" value="10"></label></div><p class="hint">A bigger weight means the prize comes up more often. Coupons come out of your margin, so keep them smaller than your markup.</p><button class="btn big">Add coupon</button></form></div>

<?php else: ?>
<div class="two"><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="do" value="settings">
<label>Message at the top of every page <input name="announce" maxlength="160" value="<?= e(setting('announce')) ?>"><small>Leave blank to hide it. {free} turns into your free shipping amount.</small></label>
<div class="f2"><label>Free shipping over ($) <input type="number" step="0.01" min="0" name="free_ship" value="<?= e(setting('free_ship')) ?>"></label><label>Shipping fee ($) <input type="number" step="0.01" min="0" name="ship_fee" value="<?= e(setting('ship_fee')) ?>"></label></div>
<div class="f2"><label>Return window (days) <input type="number" min="0" name="return_days" value="<?= e(setting('return_days')) ?>"><small>Only promise what your suppliers accept. 0 means no returns.</small></label><label>Default delivery note <input name="delivery" maxlength="160" value="<?= e(setting('delivery')) ?>"><small>Shown when a product has no delivery time of its own.</small></label></div>
<label>Business name <input name="company" maxlength="80" value="<?= e(setting('company')) ?>" placeholder="Your LLC’s name"><small>Shown as “Sold by” on products and in the footer.</small></label><label>Contact email <input type="email" name="email" maxlength="190" value="<?= e(setting('email')) ?>"><small>Shown on the Help page.</small></label>
<label>Snow <select name="snow"><?php foreach (['auto' => 'December and January only', 'on' => 'Always on', 'off' => 'Off'] as $k => $v): ?><option value="<?= $k ?>"<?= $k === setting('snow') ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
<label class="ck"><input type="checkbox" name="drop_on"<?= setting('drop_on') === '1' ? ' checked' : '' ?>> <span>Daily Drop is on</span></label><label class="ck"><input type="checkbox" name="coupons_on"<?= setting('coupons_on') === '1' ? ' checked' : '' ?>> <span>Collectible coupons are on</span></label><button class="btn big">Save settings</button></form>
<div class="panel"><h2>Sample products</h2><?php $n = (int)row('SELECT COUNT(*) n FROM products WHERE Demo=1')['n']; ?><p class="hint"><?= $n ?> sample products are showing. Remove them before you open to real customers.</p><form method="post" <?= $n ? 'data-confirm="Remove all sample products? Your own products stay."' : '' ?>><?= csrf_field() ?><input type="hidden" name="do" value="<?= $n ? 'undemo' : 'demo' ?>"><button class="btn ghost"><?= $n ? 'Remove sample products' : 'Add sample products' ?></button></form></div></div>
<?php endif; ?></div>
<?php include 'footer.php'; ?>
