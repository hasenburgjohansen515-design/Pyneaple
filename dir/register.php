<?php /* build 4 */
require 'db-connect.php';
$next = safe_next($_POST['next'] ?? ($_GET['next'] ?? 'index.php'));
if (uid()) go($next);
$err = ''; $user = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = post('username', 50); $email = post('email', 190); $pass = is_string($_POST['password'] ?? '') ? ($_POST['password'] ?? '') : '';
    if (!csrf_ok()) $err = 'Your session expired. Try again.';
    elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $user)) $err = 'Usernames need 3 to 30 letters, numbers or underscores.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Enter a working email address.';
    elseif (strlen($pass) < 8) $err = 'Use at least 8 characters for your password.';
    elseif (row('SELECT id FROM users WHERE username=? OR email=?', 'ss', [$user, $email])) $err = 'That username or email is already registered. Try signing in.';
    elseif (run('INSERT INTO users (username, email, password_hash) VALUES (?,?,?)', 'sss', [$user, $email, password_hash($pass, PASSWORD_DEFAULT)]) === 1 && ($u = row('SELECT id FROM users WHERE username=?', 's', [$user]))) { sign_in($u['id'], $user); go($next); }
    else $err = 'We couldn’t create your account. Try again in a minute.';
}
$title = 'Create an account – Pyne'; $plain = true; include 'header.php';
?>
<div class="auth"><div class="page thin"><h1>Create an account</h1><p class="hint">Save coupons, keep a watchlist and play the Daily Drop.</p>
<?php if ($err): ?><p class="flash err" role="alert"><?= e($err) ?></p><?php endif; ?>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
<label>Username <input name="username" value="<?= e($user) ?>" autocomplete="username" maxlength="30" required></label>
<label>Email <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" maxlength="190" required></label>
<label>Password <input type="password" name="password" autocomplete="new-password" minlength="8" required><small>At least 8 characters</small></label>
<button class="btn big" type="submit">Create account</button></form>
<p class="hint">Already have one? <a href="login.php?next=<?= urlencode($next) ?>">Sign in</a></p></div><img src="assets/img/hero-gift-s.webp" alt="" width="1000" height="430"></div>
<?php include 'footer.php'; ?>
