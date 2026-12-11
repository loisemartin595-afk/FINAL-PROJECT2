<?php
require 'lib.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    check_csrf();
    unset($_SESSION['user']);
    session_regenerate_id(true);
    header('Location: index.php');
    exit;
}

$mode = ($_GET['m'] ?? '') === 'register' ? 'register' : 'login';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    check_csrf();
    $q = db()->prepare('SELECT * FROM users WHERE username = ?');
    $q->execute([trim($_POST['username'] ?? '')]);
    $u = $q->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = (int)$u['id'];
        header('Location: portal.php');
        exit;
    }
    $errors[] = 'Wrong username or password.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    check_csrf();
    $mode = 'register';
    $name = trim($_POST['full_name'] ?? '');
    $user = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $pass = $_POST['password'] ?? '';

    if ($name === '') $errors[] = 'Enter your full name.';
    if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $user)) $errors[] = 'Username must be 3 to 30 letters, numbers, dots, dashes or underscores.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== ($_POST['confirm'] ?? '')) $errors[] = 'The two passwords do not match.';

    if (!$errors) {
        try {
            db()->prepare('INSERT INTO users (full_name, username, email, phone, password_hash) VALUES (?,?,?,?,?)')
                ->execute([$name, $user, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user'] = (int)db()->lastInsertId();
            header('Location: portal.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;
            $errors[] = 'That username or email is already registered.';
        }
    }
}

if (current_user() && $_SERVER['REQUEST_METHOD'] === 'GET') { header('Location: portal.php'); exit; }

page_head($mode === 'register' ? 'Create account' : 'Sign in', 'public');
$old = fn($k) => h($_POST[$k] ?? '');
?>
<header class="nav">
  <a class="brand" href="index.php"><?= crest() ?><span>Generals <em>Taekwondo</em></span></a>
  <nav aria-label="Main"><a href="index.php">Home</a></nav>
</header>

<main id="main" class="login">
  <form class="panel" method="post">
    <?= csrf_field() ?>
    <div class="login-crest"><?= crest() ?></div>
    <h1 class="sec center"><?= $mode === 'register' ? 'Create your <span class="gold">account</span>' : 'Parent <span class="gold">sign-in</span>' ?></h1>
    <?php if ($errors): ?>
      <div class="alert" role="alert"><ul><?php foreach ($errors as $e) echo '<li>' . h($e) . '</li>'; ?></ul></div>
    <?php endif; ?>

    <?php if ($mode === 'register'): ?>
      <label>Full name <input name="full_name" required autocomplete="name" value="<?= $old('full_name') ?>"></label>
      <label>Username <input name="username" required autocomplete="username" value="<?= $old('username') ?>"></label>
      <label>Email <input name="email" type="email" required autocomplete="email" value="<?= $old('email') ?>"></label>
      <label>Phone <input name="phone" type="tel" required autocomplete="tel" value="<?= $old('phone') ?>"></label>
      <label>Password <input name="password" type="password" required minlength="8" autocomplete="new-password"><span class="hint">At least 8 characters.</span></label>
      <label>Confirm password <input name="confirm" type="password" required minlength="8" autocomplete="new-password"></label>
      <button class="btn btn-red btn-block" name="register" value="1" type="submit">Create account</button>
      <p class="center">Already have an account? <a href="account.php">Sign in</a></p>
    <?php else: ?>
      <label>Username <input name="username" required autocomplete="username" autofocus value="<?= $old('username') ?>"></label>
      <label>Password <input name="password" type="password" required autocomplete="current-password"></label>
      <button class="btn btn-red btn-block" name="login" value="1" type="submit">Sign in</button>
      <p class="center">New here? <a href="account.php?m=register">Create an account</a></p>
    <?php endif; ?>
  </form>
</main>
<?php page_foot();
