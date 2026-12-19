<?php
require 'db-connect.php';
if (!empty($_SESSION['uid'])) go('index.php');
$err = ''; $user = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? ''); $email = trim($_POST['email'] ?? ''); $pass = $_POST['password'] ?? '';
    if (!csrf_ok()) $err = 'Your session expired. Please try again.';
    elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $user)) $err = 'Username must be 3–30 letters, numbers, or underscores.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Enter a valid email address.';
    elseif (strlen($pass) < 8) $err = 'Password must be at least 8 characters.';
    else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $st = $conn->prepare('INSERT INTO users (username, email, password_hash) VALUES (?,?,?)');
        $st->bind_param('sss', $user, $email, $hash);
        if ($st->execute()) {
            session_regenerate_id(true);
            $_SESSION['uid'] = $conn->insert_id; $_SESSION['username'] = $user;
            go('index.php');
        }
        $err = $conn->errno == 1062 ? 'That username or email is already registered. Try logging in.' : 'We couldn\'t create your account. Run schema.sql, then try again.';
    }
}
$title = 'Create account – Pyne';
include 'header.php';
?>
<section class="sec narrow">
<h2>Create your account</h2>
<?php if ($err): ?><p class="flash err" role="alert"><?= e($err) ?></p><?php endif; ?>
<form method="post" class="form"><?= csrf_field() ?>
<label>Username<input name="username" value="<?= e($user) ?>" autocomplete="username" required></label>
<label>Email<input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required></label>
<label>Password (8+ characters)<input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
<button class="btn" type="submit">Create account</button>
<p class="note">Already have an account? <a href="login.php"><u>Log in</u></a></p>
</form>
</section>
<?php include 'footer.php'; ?>
