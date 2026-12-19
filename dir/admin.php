<?php
require 'db-connect.php';
$msg = '';
if (isset($_POST['admin_pw'])) {
    if (csrf_ok() && hash_equals(ADMIN_PASSWORD, $_POST['admin_pw'])) { session_regenerate_id(true); $_SESSION['admin'] = true; go('admin.php'); }
    $msg = 'Wrong admin password.';
}
if (empty($_SESSION['admin'])) {
    $title = 'Admin – Pyne'; include 'header.php'; ?>
<section class="sec narrow"><h2>Admin login</h2>
<?php if ($msg): ?><p class="flash err" role="alert"><?= e($msg) ?></p><?php endif; ?>
<form method="post" class="form"><?= csrf_field() ?><label>Admin password<input type="password" name="admin_pw" required></label><button class="btn">Log in</button></form></section>
<?php include 'footer.php'; exit; }

function add_product($name, $price, $desc, $img, $cat, $market) {
    global $conn;
    if ($name === '' || $price <= 0) return false;
    if (rows('SELECT ID FROM products WHERE Name=? AND Price=?', 'sd', [$name, $price])) return false; // skip duplicates
    $st = $conn->prepare('INSERT INTO products (Name, Price, Description, Image_URL, Category, Market_Price) VALUES (?,?,?,?,?,?)');
    $st->bind_param('sdsssd', $name, $price, $desc, $img, $cat, $market);
    return $st->execute();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do'])) {
    if (!csrf_ok()) $msg = 'Session expired. Refresh and try again.';
    elseif ($_POST['do'] === 'add') {
        $msg = add_product(trim($_POST['name']), (float)$_POST['price'], trim($_POST['description']), trim($_POST['image']), trim($_POST['category']), (float)$_POST['market'])
            ? 'Product added.' : 'Not added (needs a name and price, and can\'t duplicate an existing product).';
    } elseif ($_POST['do'] === 'delete') {
        $st = $conn->prepare('DELETE FROM products WHERE ID=?'); $d = (int)$_POST['id']; $st->bind_param('i', $d); $st->execute(); $msg = 'Product deleted.';
    } elseif ($_POST['do'] === 'import' && isset($_FILES['json']) && is_uploaded_file($_FILES['json']['tmp_name'])) {
        $data = json_decode(file_get_contents($_FILES['json']['tmp_name']), true);
        if (!is_array($data)) $msg = 'That file isn\'t valid JSON.';
        else {
            $n = 0;
            foreach ($data as $r) {
                $img = (string)($r['image_url'] ?? '');
                if (stripos($img, 'example.com') !== false) $img = '';
                $n += add_product(trim((string)($r['title'] ?? '')), (float)($r['price'] ?? 0), (string)($r['description'] ?? ''), $img, (string)($r['category'] ?? ''), (float)($r['regular_market_price'] ?? 0)) ? 1 : 0;
            }
            $msg = "Imported $n new product" . ($n === 1 ? '' : 's') . ' (duplicates skipped).';
        }
    }
}
$list = rows('SELECT * FROM products ORDER BY ID DESC');
$title = 'Admin – Pyne'; include 'header.php';
?>
<section class="sec"><div class="sh"><h2>Admin</h2><a href="logout.php">Log out</a></div>
<?php if ($msg): ?><p class="flash ok" role="status"><?= e($msg) ?></p><?php endif; ?>
<div class="cartwrap">
<div>
<h3>Products (<?= count($list) ?>)</h3>
<?php foreach ($list as $p): ?>
<div class="line"><a class="lt" href="product.php?id=<?= (int)$p['ID'] ?>"><?= thumb($p) ?></a>
<div class="li"><b><?= e($p['Name']) ?></b><div class="st"><?= e($p['Category']) ?> · <?= money($p['Price']) ?></div></div>
<form method="post" onsubmit="return confirm('Delete this product?')"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$p['ID'] ?>"><button class="lnk">Delete</button></form></div>
<?php endforeach; ?>
</div>
<div>
<form method="post" class="form box"><?= csrf_field() ?><input type="hidden" name="do" value="add"><h3>Add a product</h3>
<label>Name<input name="name" required></label>
<div class="two"><label>Your price ($)<input type="number" step="0.01" min="0.01" name="price" required></label><label>Market price ($)<input type="number" step="0.01" min="0" name="market" value="0"></label></div>
<label>Category<input name="category" list="cl"><datalist id="cl"><?php foreach (categories() as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist></label>
<label>Image URL<input type="url" name="image"></label>
<label>Description<textarea name="description" rows="3"></textarea></label>
<button class="btn">Add product</button></form>
<form method="post" enctype="multipart/form-data" class="form box" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="do" value="import"><h3>Import from scraper</h3>
<p class="note">Upload the products.json your scraper made. Cost price and source link are not stored on the site.</p>
<label>products.json<input type="file" name="json" accept=".json,application/json" required></label><button class="btn">Import</button></form>
</div>
</div>
</section>
<?php include 'footer.php'; ?>
