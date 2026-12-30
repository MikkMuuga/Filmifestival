<?php
require __DIR__ . '/../app/functions.php';
require __DIR__ . '/../app/auth.php';
require_login();
$db = require __DIR__ . '/../app/db.php';

$id     = (int) filter('id');
$genres = $db->query('SELECT id, name FROM genres ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
$errors = [];

$film = ['title' => '', 'author' => '', 'school' => '', 'description' => '', 'year' => date('Y'),
         'campus' => '', 'genre_id' => '', 'video_path' => '', 'poster_path' => null, 'status' => 'submitted'];
if ($id) {
    $stmt = $db->prepare('SELECT * FROM films WHERE id = ?');
    $stmt->execute([$id]);
    $film = $stmt->fetch();
    if (!$film) {
        http_response_code(404);
        exit('Filmi ei leitud.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST) {
        exit('Fail on liiga suur. Mine tagasi ja vali väiksem pilt.');
    }
    check_csrf();

    foreach (['title', 'author', 'school', 'description', 'year', 'campus', 'genre_id', 'video_path', 'status'] as $field) {
        $value = $_POST[$field] ?? '';
        $film[$field] = is_string($value) ? trim($value) : '';
    }

    if ($film['title'] === '' || mb_strlen($film['title']) > 255) {
        $errors[] = 'Pealkiri puudub või on liiga pikk.';
    }
    if (mb_strlen($film['school']) > 255) {
        $errors[] = 'Kooli nimi on liiga pikk.';
    }
    if (!ctype_digit($film['year']) || $film['year'] < 2000 || $film['year'] > date('Y') + 1) {
        $errors[] = 'Aasta ei sobi.';
    }
    if (!isset($genres[$film['genre_id']])) {
        $errors[] = 'Vali žanr.';
    }
    if ($film['campus'] !== '' && !in_array($film['campus'], CAMPUSES, true)) {
        $errors[] = 'Linnak ei sobi.';
    }
    if (!isset(STATUSES[$film['status']])) {
        $errors[] = 'Staatus ei sobi.';
    }
    if ($film['video_path'] !== '') {
        $link = clean_vimeo_link($film['video_path']);
        if ($link) {
            $film['video_path'] = $link;
        } else {
            $errors[] = 'Video peab olema Vimeo link, näiteks https://vimeo.com/123456789.';
        }
    } elseif ($film['status'] === 'published') {
        $errors[] = 'Avaldatud filmil peab olema Vimeo link.';
    }

    $upload    = $_FILES['poster'] ?? null;
    $oldPoster = $film['poster_path'];
    if (!$errors && $upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        $path = 'posters/' . bin2hex(random_bytes(8)) . '.jpg';
        if ($upload['error'] === UPLOAD_ERR_OK
            && shrink_picture(file_get_contents($upload['tmp_name']), __DIR__ . "/uploads/$path", 640)) {
            $film['poster_path'] = $path;
        } else {
            $errors[] = 'Pilti ei saanud salvestada. Kasuta JPG, PNG või WebP faili.';
        }
    }

    if (!$errors) {
        $values = [$film['title'], $film['author'] ?: null, $film['school'] ?: null, $film['description'] ?: null,
                   $film['year'], $film['campus'] ?: null, $film['genre_id'], $film['video_path'], $film['poster_path'], $film['status']];
        if ($id) {
            $db->prepare('UPDATE films SET title=?, author=?, school=?, description=?, year=?, campus=?, genre_id=?,
                          video_path=?, poster_path=?, status=? WHERE id=?')->execute([...$values, $id]);
            if ($oldPoster && $oldPoster !== $film['poster_path']) {
                @unlink(__DIR__ . "/uploads/$oldPoster");
            }
        } else {
            $db->prepare('INSERT INTO films (title, author, school, description, year, campus, genre_id,
                          video_path, poster_path, status) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute($values);
        }
        header('Location: admin.php?saved=1');
        exit;
    }
}

$title = $id ? 'Muuda filmi' : 'Lisa film';
require __DIR__ . '/../app/admin-header.php';
?>
  <main class="wrap admin">
    <h1><?= e($title) ?></h1>
    <?php foreach ($errors as $error): ?><p class="message error"><?= e($error) ?></p><?php endforeach ?>

    <?php if (!empty($film['contact_email'])): ?>
      <div class="submitter">
        <strong>Esitas vormi kaudu:</strong> <?= e($film['contact_name']) ?>,
        <a href="mailto:<?= e($film['contact_email']) ?>"><?= e($film['contact_email']) ?></a><br>
        <strong>Saadetud link:</strong>
        <a href="<?= e($film['source_link']) ?>" target="_blank" rel="noopener noreferrer"><?= e($film['source_link']) ?></a>
      </div>
    <?php endif ?>

    <form class="form" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <label>Pealkiri <input name="title" value="<?= e($film['title']) ?>" required maxlength="255"></label>
      <label>Vimeo link <input type="url" name="video_path" value="<?= e($film['video_path']) ?>" placeholder="https://vimeo.com/123456789"></label>
      <div class="form-row">
        <label>Aasta <input type="number" name="year" value="<?= e($film['year']) ?>" required min="2000" max="<?= date('Y') + 1 ?>"></label>
        <label>Žanr
          <select name="genre_id" required>
            <option value="">Vali</option>
            <?php foreach ($genres as $genreId => $name): ?>
              <option value="<?= e($genreId) ?>" <?= (string) $genreId === (string) $film['genre_id'] ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach ?>
          </select>
        </label>
        <label>Linnak
          <select name="campus">
            <option value="">Puudub</option>
            <?php foreach (CAMPUSES as $campus): ?>
              <option <?= $campus === $film['campus'] ? 'selected' : '' ?>><?= e($campus) ?></option>
            <?php endforeach ?>
          </select>
        </label>
      </div>
      <label>Kool <input name="school" value="<?= e($film['school']) ?>" maxlength="255"></label>
      <label>Meeskond <textarea name="author" rows="2"><?= e($film['author']) ?></textarea></label>
      <label>Kirjeldus <textarea name="description" rows="5"><?= e($film['description']) ?></textarea></label>
      <label>Pilt <input type="file" name="poster" accept="image/jpeg,image/png,image/webp"></label>
      <?php if ($film['poster_path']): ?><img src="uploads/<?= e($film['poster_path']) ?>" alt="Praegune pilt" width="240"><?php endif ?>
      <label>Staatus
        <select name="status">
          <?php foreach (STATUSES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $key === $film['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach ?>
        </select>
      </label>
      <p class="hint">Külastajad näevad ainult avaldatud filme.</p>
      <div class="form-end"><button>Salvesta</button> <a href="admin.php">Tühista</a></div>
    </form>
  </main>
</body>
</html>
