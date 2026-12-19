<?php /* build 8 */
// Brings the database up to date by itself the first time a page loads after an update.
// It only adds tables, columns and starter data. It never deletes anything.
if (!isset($conn)) { http_response_code(404); exit; }
const SCHEMA = 6;

function migrate() {
    global $conn;
    $lock = row("SELECT GET_LOCK('pyne_migrate', 20) AS ok");
    $conn->query("CREATE TABLE IF NOT EXISTS settings (k VARCHAR(40) PRIMARY KEY, v TEXT) DEFAULT CHARSET=utf8mb4");
    settings(true);
    if ((int)setting('schema') >= SCHEMA) { $conn->query("DO RELEASE_LOCK('pyne_migrate')"); return; }

    $cs = ' DEFAULT CHARSET=utf8mb4';
    $sql = [
        "CREATE TABLE IF NOT EXISTS products (ID INT AUTO_INCREMENT PRIMARY KEY, Name VARCHAR(255) NOT NULL, Price DECIMAL(10,2) NOT NULL, Description TEXT, Image_URL VARCHAR(500), Category VARCHAR(100))$cs",
        "CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)$cs",
        "CREATE TABLE IF NOT EXISTS orders (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, ship_name VARCHAR(120) NOT NULL, ship_address VARCHAR(255) NOT NULL, ship_city VARCHAR(100) NOT NULL, ship_state VARCHAR(50) NOT NULL, ship_zip VARCHAR(20) NOT NULL, subtotal DECIMAL(10,2) NOT NULL, shipping DECIMAL(10,2) NOT NULL, total DECIMAL(10,2) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)$cs",
        "CREATE TABLE IF NOT EXISTS order_items (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, product_id INT NOT NULL, name VARCHAR(255) NOT NULL, price DECIMAL(10,2) NOT NULL, qty INT NOT NULL)$cs",
        "ALTER TABLE orders CONVERT TO CHARACTER SET utf8mb4",
        "ALTER TABLE order_items CONVERT TO CHARACTER SET utf8mb4",
        "CREATE TABLE IF NOT EXISTS lists (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, name VARCHAR(60) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY (user_id))$cs",
        "CREATE TABLE IF NOT EXISTS list_items (id INT AUTO_INCREMENT PRIMARY KEY, list_id INT NOT NULL, product_id INT NOT NULL, price_at DECIMAL(10,2) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY one (list_id, product_id))$cs",
        "CREATE TABLE IF NOT EXISTS reviews (id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, user_id INT NOT NULL, rating TINYINT NOT NULL, title VARCHAR(120) NOT NULL DEFAULT '', body TEXT, photo VARCHAR(200) NOT NULL DEFAULT '', bought VARCHAR(200) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY one (product_id, user_id))$cs",
        "CREATE TABLE IF NOT EXISTS coupons (id INT AUTO_INCREMENT PRIMARY KEY, label VARCHAR(80) NOT NULL, kind VARCHAR(5) NOT NULL, value DECIMAL(10,2) NOT NULL DEFAULT 0, min_sub DECIMAL(10,2) NOT NULL DEFAULT 0, days INT NOT NULL DEFAULT 30, source VARCHAR(10) NOT NULL, weight INT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1)$cs",
        "CREATE TABLE IF NOT EXISTS user_coupons (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, coupon_id INT NOT NULL, claim_key VARCHAR(40) NULL UNIQUE, expires_at DATETIME NOT NULL, used_at DATETIME NULL, order_id INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY (user_id))$cs",
        "CREATE TABLE IF NOT EXISTS drop_days (user_id INT NOT NULL, day DATE NOT NULL, plays INT NOT NULL DEFAULT 1, bonus INT NOT NULL DEFAULT 0, PRIMARY KEY (user_id, day))$cs",
        "CREATE TABLE IF NOT EXISTS drop_state (user_id INT PRIMARY KEY, streak INT NOT NULL DEFAULT 0, last_day DATE NULL, agreed TINYINT NOT NULL DEFAULT 0)$cs",
        "CREATE TABLE IF NOT EXISTS questions (id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, user_id INT NOT NULL, body VARCHAR(500) NOT NULL, answer TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY (product_id))$cs",
        "CREATE TABLE IF NOT EXISTS login_tries (ip VARCHAR(45) NOT NULL, at INT NOT NULL, KEY (ip, at))$cs",
    ];
    $cols = [
        'products' => ['Description TEXT NULL', 'Image_URL VARCHAR(500) NULL', 'Category VARCHAR(100) NULL', 'Market_Price DECIMAL(10,2) NULL', 'Gallery TEXT NULL', 'Options TEXT NULL', "Cond VARCHAR(40) NOT NULL DEFAULT 'New'", 'Demo TINYINT NOT NULL DEFAULT 0',
            "Brand VARCHAR(80) NOT NULL DEFAULT ''", "SKU VARCHAR(60) NOT NULL DEFAULT ''", "Subcat VARCHAR(80) NOT NULL DEFAULT ''", 'Features TEXT NULL', 'Specs TEXT NULL', 'In_Box TEXT NULL', 'Size_Chart TEXT NULL',
            'Stock INT NULL', 'Ship_Min INT NOT NULL DEFAULT 0', 'Ship_Max INT NOT NULL DEFAULT 0', "Ships_From VARCHAR(80) NOT NULL DEFAULT ''", "Warranty VARCHAR(300) NOT NULL DEFAULT ''", "Return_Note VARCHAR(300) NOT NULL DEFAULT ''", "Safety VARCHAR(500) NOT NULL DEFAULT ''",
            'Cost DECIMAL(10,2) NULL', "Supplier_URL VARCHAR(500) NOT NULL DEFAULT ''"],
        'orders' => ['discount DECIMAL(10,2) NOT NULL DEFAULT 0', "coupon_label VARCHAR(80) NOT NULL DEFAULT ''", "tracking VARCHAR(120) NOT NULL DEFAULT ''"],
        'order_items' => ["opt VARCHAR(200) NOT NULL DEFAULT ''", "image VARCHAR(500) NOT NULL DEFAULT ''"],
    ];
    $ok = true; $why = '';
    $try = function ($q) use ($conn, &$ok, &$why) { if ($conn->query($q)) return true; $ok = false; $why = $why ?: $conn->error; error_log('Pyne setup: ' . $conn->error); return false; };
    foreach ($sql as $q) $try($q);
    // Tables made by hand can differ from what the store expects, so line them up first. No data is removed.
    foreach (['products' => 'ID', 'users' => 'id'] as $t => $key) {
        $info = rows("SHOW COLUMNS FROM $t"); $names = array_map('strtolower', array_column($info, 'Field'));
        $auto = null; $pri = null;
        foreach ($info as $c) { if (stripos($c['Extra'], 'auto_increment') !== false) $auto = $c; if ($c['Key'] === 'PRI') $pri = $c; }
        if (!in_array('id', $names, true)) {
            if ($auto) $try("ALTER TABLE $t CHANGE `{$auto['Field']}` $key {$auto['Type']} NOT NULL AUTO_INCREMENT");
            else $try("ALTER TABLE $t ADD COLUMN $key INT NOT NULL AUTO_INCREMENT" . ($pri ? " UNIQUE" : ' PRIMARY KEY') . ' FIRST');
        } elseif (!$auto) $try("ALTER TABLE $t MODIFY $key INT NOT NULL AUTO_INCREMENT" . ($pri ? (strtolower($pri['Field']) === 'id' ? '' : ', ADD UNIQUE (' . $key . ')') : ', ADD PRIMARY KEY (' . $key . ')'));
        // Any other required column without a default would block new rows, so make it optional.
        foreach ($info as $c) if ($c['Null'] === 'NO' && $c['Default'] === null && stripos($c['Extra'], 'auto_increment') === false && $c['Key'] !== 'PRI' && !in_array(strtolower($c['Field']), ['id', 'username', 'email', 'password_hash'], true)) $try("ALTER TABLE $t MODIFY `{$c['Field']}` {$c['Type']} NULL");
    }
    $conn->query('ALTER TABLE products CONVERT TO CHARACTER SET utf8mb4');
    foreach ($cols as $t => $list) {
        $have = array_map('strtolower', array_column(rows("SHOW COLUMNS FROM $t"), 'Field'));
        foreach ($list as $c) {
            if (in_array(strtolower(strtok($c, ' ')), $have, true)) continue;
            $try("ALTER TABLE $t ADD COLUMN $c");
        }
    }
    // Keeps pages quick once there are thousands of products.
    $idx = array_column(rows('SHOW INDEX FROM products'), 'Key_name');
    foreach (['pyne_cat' => 'Category(60), ID', 'pyne_sku' => 'SKU(40)', 'pyne_name' => 'Name(60)'] as $k => $c) if (!in_array($k, $idx, true)) $conn->query("ALTER TABLE products ADD INDEX $k ($c)");
    if ($ok) {
        if (!row('SELECT id FROM coupons LIMIT 1')) {
            foreach ([
                // label, kind (pct / amt / ship), value, minimum order, days valid, source, odds
                ['5% off orders $20+', 'pct', 5, 20, 30, 'collect', 0],
                ['$3 off orders $40+', 'amt', 3, 40, 30, 'collect', 0],
                ['Free shipping on $15+', 'ship', 0, 15, 30, 'collect', 0],
                ['5% off', 'pct', 5, 0, 14, 'drop', 50],
                ['10% off orders $20+', 'pct', 10, 20, 14, 'drop', 25],
                ['Free shipping', 'ship', 0, 0, 14, 'drop', 15],
                ['$5 off orders $35+', 'amt', 5, 35, 14, 'drop', 8],
                ['$10 off orders $60+', 'amt', 10, 60, 14, 'drop', 2],
            ] as $c) run('INSERT INTO coupons (label,kind,value,min_sub,days,source,weight) VALUES (?,?,?,?,?,?,?)', 'ssddisi', $c);
        }
        // If the samples file is still uploading, leave the version alone so the next visit tries again.
        $left = setting('demo_loaded') === 'removed' ? 0 : load_demo();
        if ($left >= 0 && (setting('demo_loaded') === 'removed' || row('SELECT ID FROM products WHERE Demo=1 LIMIT 1'))) set_setting('schema', (string)SCHEMA);
        else $why = $left < 0 ? 'the sample products file hasn’t finished uploading' : ($GLOBALS['db_error'] ?: 'the sample products didn’t save');
    }
    if (setting('setup_error') !== $why) set_setting('setup_error', $why);
    $conn->query("DO RELEASE_LOCK('pyne_migrate')");
}

// Sample products, so the store looks full until the real catalog is in. Removable in Admin > Settings.
// Adds the missing ones and refreshes the ones already there. Returns how many were added, or -1 if the file isn't ready.
function load_demo() {
    $data = json_decode((string)@file_get_contents(__DIR__ . '/assets/samples.json'), true);
    if (!is_array($data) || !isset($data[0]['specs'])) return -1;
    $n = 0;
    $cols = ['Price', 'Description', 'Image_URL', 'Category', 'Market_Price', 'Gallery', 'Options', 'Brand', 'SKU', 'Subcat', 'Features', 'Specs', 'In_Box', 'Size_Chart', 'Stock', 'Ship_Min', 'Ship_Max', 'Safety', 'Name'];
    $t = 'dsssdsssssssssiiiss';
    foreach ($data as $p) {
        $v = [$p['price'], $p['desc'], $p['image'], $p['cat'], $p['was'], implode("\n", $p['gallery']), json_encode($p['options'], JSON_UNESCAPED_UNICODE), $p['brand'], $p['sku'], $p['subcat'], implode("\n", $p['features']), implode("\n", $p['specs']), implode("\n", $p['inbox']), implode("\n", $p['sizes']), $p['stock'], $p['ship'][0], $p['ship'][1], $p['safety'], $p['name']];
        if (row('SELECT ID FROM products WHERE Demo=1 AND Name=?', 's', [$p['name']])) run('UPDATE products SET ' . implode('=?,', array_slice($cols, 0, -1)) . '=? WHERE Demo=1 AND Name=?', $t, $v);
        elseif (run('INSERT INTO products (' . implode(',', $cols) . ',Demo) VALUES (' . str_repeat('?,', count($cols)) . '1)', $t, $v) > 0) $n++;
    }
    return $n;
}
