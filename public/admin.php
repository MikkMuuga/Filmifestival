<?php
require __DIR__ . '/../app/functions.php';
require __DIR__ . '/../app/auth.php';
require_login();
$db = require __DIR__ . '/../app/db.php';

$q      = filter('q');
$status = filter('status');
$where  = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[]  = 'films.title LIKE ?';
    $params[] = '%' . addcslashes($q, '%_\\') . '%';
}
if (isset(STATUSES[$status])) {
    $where[]  = 'films.status = ?';
    $params[] = $status;
}
$stmt = $db->prepare(
    'SELECT films.id, films.title, films.year, films.status, genres.name AS genre
     FROM films LEFT JOIN genres ON genres.id = films.genre_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY films.created_at DESC, films.year DESC, films.id DESC'
);
$stmt->execute($params);
$films = $stmt->fetchAll();

$title = 'Haldus';
require __DIR__ . '/../app/admin-header.php';
?>
  <main class="wrap admin">
    <div class="admin-top">
      <h1>Filmid</h1>
      <a class="button" href="edit.php">Lisa film</a>
    </div>
    <?php if (isset($_GET['saved'])): ?><p class="message">Film on salvestatud.</p><?php endif ?>

    <form class="admin-search" method="get">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Otsi pealkirja" aria-label="Otsi pealkirja">
      <select name="status" aria-label="Staatus">
        <option value="">Kõik staatused</option>
        <?php foreach (STATUSES as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $key === $status ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach ?>
      </select>
      <button>Otsi</button>
    </form>

    <p><?= film_count(count($films)) ?></p>
    <ul class="admin-list">
      <?php foreach ($films as $film): ?>
        <li>
          <a href="edit.php?id=<?= (int) $film['id'] ?>"><?= e($film['title']) ?></a>
          <span><?= e(implode(' · ', array_filter([$film['year'], $film['genre']]))) ?></span>
          <span class="status status-<?= e($film['status']) ?>"><?= e(STATUSES[$film['status']]) ?></span>
        </li>
      <?php endforeach ?>
    </ul>
  </main>
</body>
</html>
