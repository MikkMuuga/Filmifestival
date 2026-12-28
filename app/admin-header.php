<!DOCTYPE html>
<html lang="et">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= e($title) ?> – Filmiriiul</title>
  <link rel="stylesheet" href="<?= asset('style.css') ?>">
</head>
<body>
  <header class="hero hero-small">
    <div class="wrap admin-bar">
      <a class="brand" href="./">Filmiriiul</a>
      <?php if (!empty($_SESSION['user_id'])): ?>
        <a href="admin.php">Haldus</a>
        <form method="post" action="login.php">
          <?= csrf_field() ?>
          <button name="logout" value="1">Logi välja</button>
        </form>
      <?php endif ?>
    </div>
  </header>
