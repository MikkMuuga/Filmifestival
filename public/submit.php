<?php
require __DIR__ . '/../app/functions.php';
require __DIR__ . '/../app/auth.php';
$db = require __DIR__ . '/../app/db.php';
header('Cache-Control: no-store');
header('Referrer-Policy: strict-origin-when-cross-origin');

$genres = $db->query('SELECT id, name FROM genres ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
$fields = ['title', 'genre_id', 'school', 'author', 'description', 'source_link', 'contact_name', 'contact_email'];
$film   = array_fill_keys($fields, '') + ['poster_path' => null, 'status' => 'submitted', 'year' => FESTIVAL_YEAR];
$token  = filter('token');
$errors = [];

if ($token !== '') {
    $stmt = $db->prepare('SELECT * FROM films WHERE token_hash = ?');
    $stmt->execute([hash('sha256', $token)]);
    $film = $stmt->fetch();
    if (!$film) {
        http_response_code(404);
        exit('Esitatud filmi ei leitud. Kontrolli linki.');
    }
}

$pageUrl = 'submit.php?token=' . urlencode($token);
$canEdit = $film['status'] === 'submitted';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST) {
        exit('Fail on liiga suur. Mine tagasi ja vali väiksem pilt.');
    }
    check_csrf();

    if (isset($_POST['confirm'])) {
        $db->prepare("UPDATE films SET status = 'under_evaluation' WHERE token_hash = ? AND status = 'submitted'")
           ->execute([hash('sha256', $token)]);
        header("Location: $pageUrl");
        exit;
    }

    if (!$canEdit) {
        header("Location: $pageUrl");
        exit;
    }

    foreach ($fields as $field) {
        $value = $_POST[$field] ?? '';
        $film[$field] = is_string($value) ? trim($value) : '';
    }

    if (!empty($_POST['website'])) {
        $errors[] = 'Vormi ei saanud saata.';
    }
    if ($film['title'] === '' || mb_strlen($film['title']) > 255) {
        $errors[] = 'Pealkiri puudub või on liiga pikk.';
    }
    if (!isset($genres[$film['genre_id']])) {
        $errors[] = 'Vali žanr.';
    }
    if ($film['school'] === '' || mb_strlen($film['school']) > 255) {
        $errors[] = 'Kool puudub või nimi on liiga pikk.';
    }
    if ($film['author'] === '' || mb_strlen($film['author']) > 2000) {
        $errors[] = 'Meeskond puudub või tekst on liiga pikk.';
    }
    if (mb_strlen($film['description']) > 5000) {
        $errors[] = 'Kirjeldus on liiga pikk.';
    }
    if (mb_strlen($film['source_link']) > 500 || !filter_var($film['source_link'], FILTER_VALIDATE_URL)
        || !preg_match('~^https?://~i', $film['source_link'])) {
        $errors[] = 'Filmi link ei sobi. See peab algama https://';
    }
    if ($film['contact_name'] === '' || mb_strlen($film['contact_name']) > 255) {
        $errors[] = 'Kontaktisiku nimi puudub või on liiga pikk.';
    }
    if (mb_strlen($film['contact_email']) > 255 || !filter_var($film['contact_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'E-posti aadress ei sobi.';
    }

    $upload    = $_FILES['poster'] ?? null;
    $oldPoster = $film['poster_path'];
    if (!$errors && $upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        $path = 'posters/' . bin2hex(random_bytes(8)) . '.jpg';
        if ($upload['error'] === UPLOAD_ERR_OK && $upload['size'] <= 10_000_000
            && shrink_picture(file_get_contents($upload['tmp_name']), __DIR__ . "/uploads/$path", 1280)) {
            $film['poster_path'] = $path;
        } else {
            $errors[] = 'Pilti ei saanud salvestada. Kasuta kuni 10 MB JPG, PNG või WebP faili.';
        }
    }

    if (!$errors) {
        $values = array_map(fn ($field) => $film[$field] === '' ? null : $film[$field], $fields);
        $values = [...$values, clean_vimeo_link($film['source_link']) ?? '', $film['poster_path']];
        if ($token !== '') {
            $db->prepare("UPDATE films SET title=?, genre_id=?, school=?, author=?, description=?, source_link=?,
                          contact_name=?, contact_email=?, video_path=?, poster_path=?
                          WHERE token_hash=? AND status='submitted'")->execute([...$values, hash('sha256', $token)]);
            if ($oldPoster && $oldPoster !== $film['poster_path']) {
                @unlink(__DIR__ . "/uploads/$oldPoster");
            }
        } else {
            $token = bin2hex(random_bytes(20));
            $db->prepare("INSERT INTO films (title, genre_id, school, author, description, source_link,
                          contact_name, contact_email, video_path, poster_path, token_hash, year, status)
                          VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'submitted')")
               ->execute([...$values, hash('sha256', $token), FESTIVAL_YEAR]);
        }
        header('Location: submit.php?token=' . $token);
        exit;
    }
}

$showForm = $token === '' || $errors || ($canEdit && isset($_GET['edit']));
$title    = $token === '' ? 'Esita film' : 'Sinu film';
require __DIR__ . '/../app/admin-header.php';
?>
  <main class="wrap admin">
    <h1><?= e($title) ?></h1>
    <?php foreach ($errors as $error): ?><p class="message error"><?= e($error) ?></p><?php endforeach ?>

    <?php if ($showForm): ?>
      <p>TPT Filmifestival <?= e($film['year']) ?>. Pärast salvestamist saad andmed üle vaadata ja osalemise kinnitada.</p>
      <form class="form" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label class="trap" aria-hidden="true">Veebileht <input name="website" tabindex="-1" autocomplete="off"></label>
        <label>Filmi pealkiri <input name="title" value="<?= e($film['title']) ?>" required maxlength="255"></label>
        <label>Žanr
          <select name="genre_id" required>
            <option value="">Vali</option>
            <?php foreach ($genres as $genreId => $name): ?>
              <option value="<?= e($genreId) ?>" <?= (string) $genreId === (string) $film['genre_id'] ? 'selected' : '' ?>><?= e(genre_title($name)) ?></option>
            <?php endforeach ?>
          </select>
        </label>
        <label>Link filmile <input type="url" name="source_link" value="<?= e($film['source_link']) ?>" required maxlength="500" placeholder="https://"></label>
        <p class="hint">Vimeo, YouTube, Google Drive või OneDrive. Kontrolli, et link avaneks ka teistel.</p>
        <label>Kool <input name="school" value="<?= e($film['school']) ?>" required maxlength="255"></label>
        <label>Meeskond <textarea name="author" rows="3" required maxlength="2000"><?= e($film['author']) ?></textarea></label>
        <label>Kirjeldus <textarea name="description" rows="5" maxlength="5000"><?= e($film['description']) ?></textarea></label>
        <label>Pilt filmist <input type="file" name="poster" accept="image/jpeg,image/png,image/webp"></label>
        <?php if ($film['poster_path']): ?><img src="uploads/<?= e($film['poster_path']) ?>" alt="Praegune pilt" width="240"><?php endif ?>
        <div class="form-row">
          <label>Kontaktisik <input name="contact_name" value="<?= e($film['contact_name']) ?>" required maxlength="255" autocomplete="name"></label>
          <label>E-post <input type="email" name="contact_email" value="<?= e($film['contact_email']) ?>" required maxlength="255" autocomplete="email"></label>
        </div>
        <p class="hint">Kontaktandmeid näevad ainult korraldajad.</p>
        <div class="form-end">
          <button>Salvesta ja vaata üle</button>
          <a href="<?= e($token === '' ? './' : $pageUrl) ?>">Tühista</a>
        </div>
      </form>

    <?php else: ?>
      <div class="review">
        <dl>
          <?php if ($film['poster_path']): ?><img src="uploads/<?= e($film['poster_path']) ?>" alt=""><?php endif ?>
          <dt>Pealkiri</dt><dd><?= e($film['title']) ?></dd>
          <dt>Žanr</dt><dd><?= e(genre_title($genres[$film['genre_id']] ?? '')) ?></dd>
          <dt>Link filmile</dt><dd><a href="<?= e($film['source_link']) ?>" target="_blank" rel="noopener noreferrer"><?= e($film['source_link']) ?></a></dd>
          <dt>Kool</dt><dd><?= e($film['school']) ?></dd>
          <dt>Meeskond</dt><dd><?= nl2br(e($film['author'])) ?></dd>
          <?php if ($film['description']): ?><dt>Kirjeldus</dt><dd><?= nl2br(e($film['description'])) ?></dd><?php endif ?>
          <dt>Kontaktisik</dt><dd><?= e($film['contact_name']) ?>, <?= e($film['contact_email']) ?></dd>
        </dl>

        <aside>
          <span class="status status-<?= e($film['status']) ?>"><?= e(STATUSES[$film['status']]) ?></span>
          <?php if ($canEdit): ?>
            <h2>Kas kõik on õige?</h2>
            <p>Film jõuab hindamisele alles siis, kui osalemise kinnitad. Pärast seda andmeid enam muuta ei saa.</p>
            <form method="post">
              <?= csrf_field() ?>
              <button name="confirm" value="1">Kinnita osalemine ja saada hindamisele</button>
            </form>
            <a href="<?= e($pageUrl) ?>&amp;edit=1">Muuda andmeid</a>
            <p class="hint">Kui tahad hiljem jätkata, salvesta selle lehe aadress.</p>
          <?php elseif ($film['status'] === 'under_evaluation'): ?>
            <h2>Aitäh, osalemine on kinnitatud!</h2>
            <p>Film on saadetud hindamisele. Salvesta selle lehe aadress, siis näed siin filmi staatust.</p>
          <?php else: ?>
            <h2>Film on avaldatud</h2>
            <a href="film.php?id=<?= (int) $film['id'] ?>">Vaata filmiriiulis</a>
          <?php endif ?>
        </aside>
      </div>
    <?php endif ?>
  </main>
</body>
</html>
