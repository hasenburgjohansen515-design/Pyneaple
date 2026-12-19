<?php
require 'db-connect.php';
$next = $_GET['next'] ?? $_POST['next'] ?? 'index.php';
if (!preg_match('/^[a-z\-]+\.php$/', $next)) $next = 'index.php';   // only allow our own pages
if (!empty($_SESSION['uid'])) go($next);
$err = ''; $id = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['login'] ?? '');
    if (!csrf_ok()) $err = 'Your session expired. Please try again.';
    else {
        $u = rows('SELECT id, username, password_hash FROM users WHERE username=? OR email=? LIMIT 1', 'ss', [$id, $id])[0] ?? null;
        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id']; $_SESSION['username'] = $u['username'];
            go($next);
        }
        $err = 'That username/email and password don\'t match.';
    }
}
$title = 'Log in – Pyne';
include 'header.php';
?>
<section class="sec narrow">
<h2>Log in</h2>
<?php if ($err): ?><p class="flash err" role="alert"><?= e($err) ?></p><?php endif; ?>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
<label>Username or email<input name="login" value="<?= e($id) ?>" autocomplete="username" required></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<button class="btn" type="submit">Log in</button>
<p class="note">New here? <a href="register.php"><u>Create an account</u></a></p>
</form>
</section>
<?php include 'footer.php'; ?>
