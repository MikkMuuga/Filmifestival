<?php
require __DIR__ . '/../app/functions.php';
require __DIR__ . '/../app/auth.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if (isset($_POST['logout'])) {
        $_SESSION = [];
        session_destroy();
        header('Location: ./');
        exit;
    }

    $db   = require __DIR__ . '/../app/db.php';
    $stmt = $db->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([strtolower(trim((string) ($_POST['email'] ?? '')))]);
    $user = $stmt->fetch();

    if ($user && password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        header('Location: admin.php');
        exit;
    }
    sleep(1);
    $error = 'Vale e-post või parool.';
}

$title = 'Logi sisse';
require __DIR__ . '/../app/admin-header.php';
?>
  <main class="wrap admin">
    <h1>Logi sisse</h1>
    <?php if ($error): ?><p class="message error"><?= e($error) ?></p><?php endif ?>
    <form class="form" method="post">
      <?= csrf_field() ?>
      <label>E-post <input type="email" name="email" required autocomplete="username"></label>
      <label>Parool <input type="password" name="password" required autocomplete="current-password"></label>
      <button>Logi sisse</button>
    </form>
  </main>
</body>
</html>
