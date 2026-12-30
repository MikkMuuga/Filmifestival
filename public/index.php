<?php
require __DIR__ . '/../app/functions.php';
$db = require __DIR__ . '/../app/db.php';
header('Cache-Control: no-store');

$q      = filter('q');
$year   = filter('year');
$genre  = filter('genre');
$campus = filter('campus');
$searching = $q . $year . $genre . $campus !== '';

$years = $db->query(
    "SELECT year, COUNT(*) AS total FROM films
     WHERE status = 'published' GROUP BY year ORDER BY year DESC"
)->fetchAll();

$films = [];
if ($searching) {
    $where  = ["films.status = 'published'"];
    $params = [];

    if ($q !== '') {
        $like     = '%' . addcslashes($q, '%_\\') . '%';
        $where[]  = '(films.title LIKE ? OR films.author LIKE ? OR films.school LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    if ($year !== '') {
        $where[]  = 'films.year = ?';
        $params[] = $year;
    }
    if ($genre !== '') {
        $where[]  = 'genres.name = ?';
        $params[] = $genre;
    }
    if ($campus !== '') {
        $where[]  = 'films.campus = ?';
        $params[] = $campus;
    }

    $stmt = $db->prepare(
        'SELECT films.*, genres.name AS genre
         FROM films
         LEFT JOIN genres ON genres.id = films.genre_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY films.year DESC, films.title'
    );
    $stmt->execute($params);
    $films = $stmt->fetchAll();
}

$yearPage   = $films && $year !== '' && $q . $genre . $campus === '';
$genreCards = $yearPage ? array_count_values(array_filter(array_column($films, 'genre'))) : [];
ksort($genreCards);
$yearImage  = $yearPage ? year_image((int) $year) : null;

$shelf = in_array($year, array_map('strval', array_column($years, 'year')), true)
    ? 'TPTFF’' . substr($year, -2) . ' filmiriiul'
    : '';

$groups = [];
foreach ($films as $film) {
    $groups[$film['year']][] = $film;
}

$filters = [
    'year'   => ['Aasta', $year, array_column($years, 'year')],
    'genre'  => ['Žanr', $genre, $db->query('SELECT name FROM genres ORDER BY id')->fetchAll(PDO::FETCH_COLUMN)],
    'campus' => ['Linnak', $campus, $db->query("SELECT DISTINCT campus FROM films WHERE status = 'published' AND campus <> '' ORDER BY campus")->fetchAll(PDO::FETCH_COLUMN)],
];
?>
<!DOCTYPE html>
<html lang="et">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($shelf ?: 'Filmiriiul') ?></title>
  <link rel="stylesheet" href="<?= asset('style.css') ?>">
</head>
<body>
  <header class="banner" id="banner">
    <h1><?= e($shelf ?: 'Filmiriiul') ?></h1>
    <?php if ($shelf): ?>
      <nav aria-label="Asukoht">
        <a href="./">Filmiriiul</a>
        <?php if ($genre !== ''): ?>
          <a href="?year=<?= e($year) ?>"><?= e($shelf) ?></a>
          <span aria-current="page"><?= e(genre_title($genre)) ?></span>
        <?php else: ?>
          <span aria-current="page"><?= e($shelf) ?></span>
        <?php endif ?>
      </nav>
    <?php endif ?>
  </header>

  <?php if (!$yearPage): ?>
  <div class="search-band">
    <div class="wrap">
      <form id="search" class="search" method="get" autocomplete="off">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Otsi filmi, autorit või kooli" aria-label="Otsi filmi, autorit või kooli" autocomplete="off">
        <div class="filters">
          <?php foreach ($filters as $name => [$label, $selected, $options]): ?>
            <?php if (!$options) continue; ?>
            <label class="filter">
              <?php if ($name !== 'year' && $name !== 'genre'): ?>
                <span class="filter-title"><?= e($label) ?></span>
              <?php endif ?>
              <span class="select">
                <select name="<?= e($name) ?>" aria-label="<?= e($label) ?>">
                  <option value=""><?= e($name === 'year' || $name === 'genre' ? $label : 'Kõik') ?></option>
                  <?php foreach ($options as $option): ?>
                    <option value="<?= e($option) ?>" <?= (string) $option === $selected ? 'selected' : '' ?>><?= e($name === 'genre' ? genre_title((string) $option) : $option) ?></option>
                  <?php endforeach ?>
                </select>
              </span>
            </label>
          <?php endforeach ?>
          <button>Otsi</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif ?>

  <main id="results" class="wrap" aria-live="polite">
    <?php if ($yearPage): ?>

      <div class="genres">
        <?php foreach ($genreCards as $name => $total): ?>
          <a class="genre" href="?<?= e(http_build_query(['year' => $year, 'genre' => $name])) ?>">
            <?php if ($yearImage): ?>
              <img src="<?= e($yearImage) ?>" alt="">
            <?php else: ?>
              <span class="year-number"><?= e($year) ?></span>
            <?php endif ?>
            <span class="genre-count"><?= e(genre_count($name, $total)) ?></span>
            <span class="genre-button"><?= e(genre_title($name)) ?></span>
          </a>
        <?php endforeach ?>
      </div>

    <?php elseif ($searching): ?>

      <div class="summary">
        <strong><?= $films ? ($genre !== '' ? genre_count($genre, count($films)) : film_count(count($films))) : 'Ühtegi filmi ei leitud' ?></strong>
        <a href="./">Tühjenda filtrid</a>
      </div>

      <?php foreach ($groups as $groupYear => $groupFilms): ?>
        <section class="group">
          <?php if (count($groups) > 1): ?><h2><?= e($groupYear) ?></h2><?php endif ?>
          <div class="films">
            <?php foreach ($groupFilms as $film): ?>
              <a class="film-card" href="film.php?id=<?= (int) $film['id'] ?>">
                <?php if ($film['poster_path']): ?>
                  <img src="uploads/<?= e($film['poster_path']) ?>" alt="" loading="lazy">
                <?php endif ?>
                <span class="film-text">
                  <strong><?= e($film['title']) ?></strong>
                  <span><?= e(implode(' · ', array_filter([$film['genre'], $film['year']]))) ?></span>
                </span>
              </a>
            <?php endforeach ?>
          </div>
        </section>
      <?php endforeach ?>

    <?php elseif (!$years): ?>

      <p class="empty">Riiul on veel tühi. Filmid ilmuvad siia, kui need on avaldatud.</p>

    <?php else: ?>

      <div class="years">
        <?php foreach ($years as $row): $image = year_image((int) $row['year']); ?>
          <a class="year<?= $image ? ' has-image' : '' ?>" href="?year=<?= e($row['year']) ?>">
            <?php if ($image): ?>
              <img src="<?= e($image) ?>" alt="Filmifestival <?= e($row['year']) ?>">
            <?php else: ?>
              <span class="year-number"><?= e($row['year']) ?></span>
            <?php endif ?>
            <span class="year-foot">
              <strong>TPTFF’<?= e(substr((string) $row['year'], -2)) ?></strong>
              <span><?= film_count((int) $row['total']) ?></span>
            </span>
          </a>
        <?php endforeach ?>
      </div>

    <?php endif ?>
  </main>
  <footer class="submit-band">
    <div class="wrap">
      <strong>Tegid filmi?</strong>
      <a class="button" href="submit.php">Esita film festivalile</a>
    </div>
  </footer>
  <script src="<?= asset('script.js') ?>"></script>
</body>
</html>
