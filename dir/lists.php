<?php /* build 6 */
require 'db-connect.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && uid() && csrf_ok()) {
    $l = (int)($_POST['list'] ?? 0); $own = row('SELECT id FROM lists WHERE id=? AND user_id=?', 'ii', [$l, uid()]);
    if (post('do') === 'new' && post('name', 60) !== '' && (int)row('SELECT COUNT(*) n FROM lists WHERE user_id=?', 'i', [uid()])['n'] < 30) { default_list(); run('INSERT INTO lists (user_id,name) VALUES (?,?)', 'is', [uid(), post('name', 60)]); }
    elseif ($own && post('do') === 'rename' && post('name', 60) !== '') run('UPDATE lists SET name=? WHERE id=?', 'si', [post('name', 60), $l]);
    elseif ($own && post('do') === 'delete' && $l !== default_list()) { run('DELETE FROM list_items WHERE list_id=?', 'i', [$l]); run('DELETE FROM lists WHERE id=?', 'i', [$l]); $l = 0; }
    go('lists.php' . ($own && $l ? '?l=' . $l : ''));
}
$lists = []; $cur = null; $was = [];
if (uid()) {
    $def = default_list(); $lists = rows('SELECT l.*, (SELECT COUNT(*) FROM list_items i WHERE i.list_id=l.id) n FROM lists l WHERE user_id=? ORDER BY id', 'i', [uid()]);
    foreach ($lists as $l) if (!$cur || (int)$l['id'] === (int)get('l')) $cur = $l;
    foreach (rows('SELECT product_id, price_at FROM list_items WHERE list_id=? ORDER BY id DESC', 'i', [(int)$cur['id']]) as $r) $was[(int)$r['product_id']] = (float)$r['price_at'];
} else $was = array_reverse(array_map('floatval', $_SESSION['saved'] ?? []), true);
$items = by_ids(array_keys($was)); $title = 'Your watchlist – Pyne'; include 'header.php';
?>
<div class="page wide"><div class="sh"><div><h1><?= e($cur['name'] ?? 'Watchlist') ?></h1><p>We keep the price from the day you saved each item, so you can see when it drops.</p></div></div>
<?php if (!uid()): ?><p class="flash info">These are saved on this device for now. <a href="login.php?next=lists.php">Sign in</a> to keep them and sort them into lists.</p><?php else: ?>
<div class="listbar"><nav aria-label="Your lists"><?php foreach ($lists as $l): ?><a href="lists.php?l=<?= (int)$l['id'] ?>"<?= $l['id'] === $cur['id'] ? ' aria-current="true"' : '' ?>><?= e($l['name']) ?> <em><?= (int)$l['n'] ?></em></a><?php endforeach; ?></nav>
<form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="new"><input name="name" maxlength="60" placeholder="New list name" aria-label="New list name" required><button class="btn ghost">Create list</button></form>
<?php if ((int)$cur['id'] !== $def): ?><form method="post" data-confirm="Delete this list? The items in it will be removed from this list."><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="list" value="<?= (int)$cur['id'] ?>"><button class="lnk">Delete list</button></form><?php endif; ?></div><?php endif; ?>
<?php if ($items): $rt = ratings(array_keys($items)); ?><div class="grid"><?php foreach ($items as $id => $p): $d = round($was[$id] - $p['Price'], 2); ?><div class="saved"><?php if ($d > 0): ?><p class="drop-n">Down <?= money($d) ?> since you saved it</p><?php elseif ($d < 0): ?><p class="up-n">Up <?= money(-$d) ?> since you saved it</p><?php endif; ?><?= card($p, $rt[$id] ?? null) ?><?php if (uid()): ?><button type="button" class="lnk" data-lists-for="<?= $id ?>">Add to a list</button><?php endif; ?></div><?php endforeach; ?></div>
<?php else: ?><div class="empty"><img src="assets/img/parcel-s.webp" alt="" width="180" height="180"><h3>Nothing here yet</h3><p>Tap the heart on anything you like and it’ll be waiting here.</p><a class="btn" href="category.php">Find something</a></div><?php endif; ?></div>
<?php include 'footer.php'; ?>
