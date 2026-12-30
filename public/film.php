<?php
require __DIR__ . '/../app/functions.php';
$db = require __DIR__ . '/../app/db.php';
header('Cache-Control: no-store');

$stmt = $db->prepare(
    "SELECT films.*, genres.name AS genre
     FROM films
     LEFT JOIN genres ON genres.id = films.genre_id
     WHERE films.id = ? AND films.status = 'published'"
);
$stmt->execute([filter('id')]);
$film = $stmt->fetch();

if (!$film) {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="et">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($film ? $film['title'] : 'Filmi ei leitud') ?> – Filmiriiul</title>
  <link rel="stylesheet" href="<?= asset('style.css') ?>">
</head>
<body>
  <header class="hero hero-small">
    <div class="wrap"><a class="brand" href="./">Filmiriiul</a></div>
  </header>
  <main class="wrap film">
    <?php if (!$film): ?>
      <h1>Filmi ei leitud</h1>
      <p><a href="./">Tagasi filmiriiulisse</a></p>
    <?php else: ?>
      <?php if ($player = vimeo_player($film['video_path'])): ?>
        <iframe src="<?= e($player) ?>" title="<?= e($film['title']) ?>" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>
      <?php elseif ($film['video_path']): ?>
        <video controls preload="metadata" src="uploads/<?= e($film['video_path']) ?>"
          <?php if ($film['poster_path']): ?>poster="uploads/<?= e($film['poster_path']) ?>"<?php endif ?>></video>
      <?php else: ?>
        <p class="no-video">Selle filmi video puudub.</p>
      <?php endif ?>
      <h1><?= e($film['title']) ?></h1>
      <p class="meta"><?= e(implode(' · ', array_filter([$film['year'], $film['genre'], $film['school'], $film['campus']]))) ?></p>
      <?php if ($film['description']): ?><p><?= nl2br(e($film['description'])) ?></p><?php endif ?>
      <?php if ($film['author']): ?><h2>Meeskond</h2><p><?= nl2br(e($film['author'])) ?></p><?php endif ?>
      <p class="links">
        <?php if ($player): ?><a href="<?= e($film['video_path']) ?>">Ava Vimeos</a><?php endif ?>
        <a href="./?year=<?= e($film['year']) ?>">Kõik <?= e($film['year']) ?>. aasta filmid</a>
      </p>
    <?php endif ?>
  </main>
</body>
</html>
