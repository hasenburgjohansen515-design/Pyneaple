<?php /* build 7 */
// Small requests the pages make in the background (search suggestions, cart panel, game, etc.).
require 'db-connect.php';
require 'parts.php';
function out($a) { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); exit(json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)); }
$a = get('a', 20);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($a === 'suggest') {
        $q = get('q', 60); if (mb_strlen($q) < 2) out(['p' => [], 'c' => []]);
        $p = [];
        foreach (find_products(['q' => $q, 'cat' => get('cat'), 'sort' => 'new'], 0, 8) as $r) $p[] = ['id' => (int)$r['ID'], 'n' => $r['Name'], 'c' => (string)$r['Category'], 'p' => money($r['Price']), 'i' => small_img(main_img($r))];
        $c = array_values(array_filter(categories(), function ($x) use ($q) { return stripos($x, $q) !== false; }));
        out(['p' => $p, 'c' => array_slice($c, 0, 3)]);
    }
    if ($a === 'feed') { $n = max(0, min(5000, (int)get('from'))); $l = find_products(filters_from_get(), $n, 12); out(['html' => cards($l), 'n' => count($l)]); }
    if ($a === 'cart') out(['html' => cart_panel(), 'count' => cart_count()]);
    if ($a === 'drop') out(['html' => drop_panel()]);
    if ($a === 'quick') {
        $p = row('SELECT * FROM products WHERE ID=?', 'i', [(int)get('id')]); if (!$p) out(['ok' => false]);
        out(['ok' => true, 'html' => '<div class="quick"><div class="qi"><div class="im">' . img(main_img($p), $p['Name'], false, 'data-main') . '</div></div><div><h2>' . e($p['Name']) . '</h2><p class="meta">' . price_html($p) . '</p>' . buy_box($p, true) . '<a class="lnk" href="product.php?id=' . (int)$p['ID'] . '">See full details</a></div></div>']);
    }
    if ($a === 'lists') {
        if (!uid()) out(['ok' => false, 'login' => true]);
        $id = (int)get('id'); default_list(); $h = '<h2>Add to a list</h2><form data-lists="' . $id . '">';
        foreach (rows('SELECT l.id, l.name, (SELECT COUNT(*) FROM list_items i WHERE i.list_id=l.id AND i.product_id=?) has FROM lists l WHERE l.user_id=? ORDER BY l.id', 'ii', [$id, uid()]) as $l) $h .= '<label class="ck"><input type="checkbox" name="list" value="' . (int)$l['id'] . '"' . ($l['has'] ? ' checked' : '') . '> <span>' . e($l['name']) . '</span></label>';
        out(['ok' => true, 'html' => $h . '<div class="newl"><input name="name" maxlength="60" placeholder="New list, like Gifts for Mom" aria-label="New list name"><button class="btn">Create</button></div></form>']);
    }
    http_response_code(404); out(['ok' => false]);
}

if (!csrf_ok()) { http_response_code(400); out(['ok' => false, 'msg' => 'Your session expired. Refresh the page and try again.']); }
if ($a === 'cart') { $ok = cart_post(); out(['ok' => $ok, 'html' => cart_panel(), 'count' => cart_count(), 'msg' => $ok ? '' : 'There aren’t any more of those to add.']); }
if ($a === 'save') { $on = toggle_save((int)($_POST['id'] ?? 0)); out(['ok' => $on !== null, 'on' => $on, 'count' => count(saved_ids()), 'user' => uid() > 0]); }
if (!uid()) out(['ok' => false, 'login' => true, 'msg' => 'Sign in first.']);

if ($a === 'list') {   // put a product in one of your lists, or take it out
    $pid = (int)($_POST['id'] ?? 0); $p = row('SELECT Price FROM products WHERE ID=?', 'i', [$pid]); $name = post('name', 60);
    if (!$p) out(['ok' => false]);
    if ($name !== '') {
        if ((int)(row('SELECT COUNT(*) n FROM lists WHERE user_id=?', 'i', [uid()])['n'] ?? 0) >= 30) out(['ok' => false, 'msg' => 'You can have up to 30 lists.']);
        run('INSERT INTO lists (user_id, name) VALUES (?,?)', 'is', [uid(), $name]); $lid = (int)$conn->insert_id; $on = true;
    } else { $lid = (int)($_POST['list'] ?? 0); $on = ($_POST['on'] ?? '') === '1'; }
    if (!$lid) $lid = (int)(row('SELECT MAX(id) id FROM lists WHERE user_id=?', 'i', [uid()])['id'] ?? 0);
    $own = row('SELECT name FROM lists WHERE id=? AND user_id=?', 'ii', [$lid, uid()]); if (!$own) out(['ok' => false]);
    if ($on) run('INSERT IGNORE INTO list_items (list_id, product_id, price_at) VALUES (?,?,?)', 'iid', [$lid, $pid, $p['Price']]); else run('DELETE FROM list_items WHERE list_id=? AND product_id=?', 'ii', [$lid, $pid]);
    saved_ids(true); out(['ok' => true, 'on' => is_saved($pid), 'count' => count(saved_ids()), 'msg' => ($on ? 'Added to ' : 'Removed from ') . $own['name']]);
}
if ($a === 'collect') {
    $c = setting('coupons_on') === '1' ? row("SELECT * FROM coupons WHERE id=? AND source='collect' AND active=1", 'i', [(int)($_POST['id'] ?? 0)]) : null;
    if (!$c) out(['ok' => false, 'msg' => 'That coupon has ended.']);
    give_coupon((int)$c['id'], (int)$c['days'], 'c' . $c['id'] . 'u' . uid());
    out(['ok' => true, 'msg' => 'Collected. We’ll apply it when your order qualifies.']);
}
if ($a === 'drop') {
    $d = post('do', 10); drop_state();
    if ($d === 'agree') run('UPDATE drop_state SET agreed=1 WHERE user_id=?', 'i', [uid()]);
    elseif ($d === 'bonus') run('UPDATE drop_days SET bonus=bonus+1, plays=plays+1 WHERE user_id=? AND day=? AND bonus<' . DROP_BONUS, 'is', [uid(), date('Y-m-d')]);
    elseif ($d === 'play') {
        $r = drop_play(); if (!$r) out(['ok' => false, 'msg' => 'No plays left right now.', 'html' => drop_panel()]);
        out(['ok' => true, 'prize' => $r['prize']['label'], 'days' => (int)$r['prize']['days'], 'week' => $r['week'], 'html' => drop_panel()]);
    }
    out(['ok' => true, 'html' => drop_panel()]);
}
out(['ok' => false]);
