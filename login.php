<?php
// login.php
require_once __DIR__ . '/inc/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $locked   = max(0, ($_SESSION['lock_until'] ?? 0) - time());

    if ($locked > 0) {
        $error = 'Too many failed attempts. Try again in ' . ceil($locked / 60) . ' minute(s).';
    } elseif ($username === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        $user = db_one('SELECT * FROM users WHERE username = ? AND is_active = 1', [$username]);
        // Always run password_verify so the response time does not reveal valid usernames.
        $hash = $user ? $user['password_hash'] : password_hash('not-a-real-user', PASSWORD_DEFAULT);
        $ok   = password_verify($password, $hash) && $user;

        if ($ok) {
            session_regenerate_id(true);      // prevents session fixation
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            $_SESSION['user_id']       = (int)$user['user_id'];
            $_SESSION['username']      = $user['username'];
            $_SESSION['full_name']     = $user['full_name'];
            $_SESSION['role']          = $user['role'];
            $_SESSION['last_activity'] = time();
            db_run('UPDATE users SET last_login = NOW() WHERE user_id = ?', [$user['user_id']]);
            audit('LOGIN', 'users', (string)$user['user_id']);
            redirect('dashboard.php');
        }

        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) {
            $_SESSION['lock_until'] = time() + 300;
            $_SESSION['fails'] = 0;
        }
        audit('LOGIN_FAILED', 'users', null, 'Username tried: ' . $username);
        $error = 'Incorrect username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Log in | <?= e(APP_SHORT) ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth">
<div class="auth-layout">

  <aside class="auth-aside">
    <div class="auth-brand"><span class="brand-mark">S</span><span><?= e(APP_SHORT) ?></span></div>
    <svg class="route-art" viewBox="0 0 400 240" role="img" aria-label="A school route with stops leading to the school">
      <path class="route-line" d="M20 205 C100 205 100 135 180 135 S260 75 320 75 S370 45 380 32"/>
      <circle class="stop" cx="20" cy="205" r="7"/>
      <circle class="stop" cx="180" cy="135" r="7"/>
      <circle class="stop" cx="320" cy="75" r="7"/>
      <rect class="school" x="366" y="14" width="30" height="30" rx="6"/>
      <path class="school-roof" d="M371 26 l10 -8 l10 8 z"/>
    </svg>
    <h2>Every learner, every stop, every trip.</h2>
    <p>Routes, vehicles, drivers, boarding records and fees in one safe place.</p>
  </aside>

  <section class="auth-main">
    <div class="auth-panel">
      <h1>Welcome back</h1>
      <p class="muted">Log in to manage school transport.</p>

      <?php foreach (flash_all() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
      <?php endforeach; ?>
      <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>

      <form method="post" action="login.php" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field">
          <label for="username">Username</label>
          <input id="username" name="username" type="text" value="<?= e($username) ?>" required autofocus>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <div class="pw-wrap">
            <input id="password" name="password" type="password" required>
            <button type="button" class="pw-toggle" id="pwToggle" aria-label="Show password">Show</button>
          </div>
        </div>
        <button class="btn" type="submit">Log in</button>
      </form>
      <p class="auth-foot">Accounts are created by the system administrator.<br>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?></p>
    </div>
  </section>
</div>
<script>
  (function () {
    var btn = document.getElementById('pwToggle'), pw = document.getElementById('password');
    btn.addEventListener('click', function () {
      var show = pw.type === 'password';
      pw.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  })();
</script>
</body>
</html>
