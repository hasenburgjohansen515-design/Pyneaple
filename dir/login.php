<?php /* build 5 */
require 'db-connect.php';
$next = safe_next($_POST['next'] ?? ($_GET['next'] ?? 'index.php'));
if (uid()) go($next);
$err = ''; $id = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = post('login', 255);
    if (!csrf_ok()) $err = 'Your session expired. Try again.';
    elseif (too_many_tries()) $err = 'Too many tries. Wait 15 minutes, then try again.';
    else {
        $u = row('SELECT id, username, password_hash FROM users WHERE username=? OR email=? LIMIT 1', 'ss', [$id, $id]);
        if ($u && password_verify(is_string($_POST['password'] ?? '') ? $_POST['password'] : '', $u['password_hash'])) { sign_in($u['id'], $u['username']); go($next); }
        count_try(); $err = 'That username or email doesn’t match that password.';
    }
}
$title = 'Sign in – Pyne'; $plain = true; include 'header.php';
?>
<div class="auth"><div class="page thin"><h1>Sign in</h1>
<?php if ($err): ?><p class="flash err" role="alert"><?= e($err) ?></p><?php endif; ?>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
<label>Username or email <input name="login" value="<?= e($id) ?>" autocomplete="username" required></label>
<label>Password <input type="password" name="password" autocomplete="current-password" required></label>
<button class="btn big" type="submit">Sign in</button></form>
<p class="hint">New here? <a href="register.php?next=<?= urlencode($next) ?>">Create an account</a></p></div><img src="assets/img/hero-room-s.webp" alt="" width="1000" height="430"></div>
<?php include 'footer.php'; ?>
