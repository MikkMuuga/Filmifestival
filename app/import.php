<?php
require __DIR__ . '/functions.php';
$db   = require __DIR__ . '/db.php';
$site = getenv('OLD_SITE') ?: 'https://filmifestival.tptlive.ee';
$up   = __DIR__ . '/../public/uploads';

function download(string $url, ?array $post = null): ?string
{
    $c = curl_init($url);
    curl_setopt_array($c, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_USERAGENT      => 'Filmiriiul import',
    ]);
    if ($post) {
        curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($c);
    return $body !== false && curl_getinfo($c, CURLINFO_RESPONSE_CODE) === 200 ? $body : null;
}

function save_picture(string $url, string $file, int $maxWidth): bool
{
    if (is_file($file)) {
        return true;
    }
    $data = download($url);
    return $data !== null && shrink_picture($data, $file, $maxWidth);
}

function vimeo_link(string $site, int $id, ?string &$answer): ?string
{
    $answer = download("$site/wp-admin/admin-ajax.php", ['action' => 'haru_video_modal', 'video_id' => $id]);
    $text   = stripslashes(html_entity_decode((string) $answer));
    if (!preg_match('~vimeo\.com/(?:video/)?(\d{6,})(?:(?:\?|/|[^"\'\s]*&)(?:h=)?([0-9a-f]{8,}))?~', $text, $m)) {
        return null;
    }
    return "https://vimeo.com/$m[1]" . (isset($m[2]) ? "/$m[2]" : '');
}

$db->exec('ALTER TABLE films MODIFY author TEXT');
$db->exec('ALTER TABLE films ADD COLUMN IF NOT EXISTS school VARCHAR(255) AFTER author');
$db->exec("DELETE FROM films WHERE author = 'TEST'");

$films  = json_decode(file_get_contents(__DIR__ . '/films.json'), true);
$genres = $db->query('SELECT name, id FROM genres')->fetchAll(PDO::FETCH_KEY_PAIR);
$insert = $db->prepare(
    "INSERT IGNORE INTO films (id, title, author, school, description, year, genre_id, video_path, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, '', 'published')"
);
foreach ($films as $f) {
    $insert->execute([$f['id'], $f['title'], $f['author'], $f['school'], $f['description'], $f['year'], $genres[$f['genre']]]);
}
echo count($films) . " filmi on andmebaasis.\n";

$years = [
    2026 => '2026/05/20260205_TPTFF26_sotsiaalmeedia-logo_v01.png',
    2025 => '2025/01/TPTFF25_fb-profiil_v01-1024x1024.png',
    2024 => '2024/07/409704069_854080519843483_6181330882796494011_n-1024x1024.jpg',
    2022 => '2022/03/filmiriiul22-1024x576.jpg',
    2020 => '2020/03/TPTFF20_logo_with_backround-1024x576.png',
    2019 => '2019/03/tpt_ff_19-1024x576.jpg',
    2018 => '2019/03/tptff_18_3-1024x576.png',
    2017 => '2019/03/tptff_17_2-1024x576.png',
    2016 => '2018/10/tptff_16-1024x576.png',
];
foreach ($years as $year => $path) {
    if (!save_picture("$site/wp-content/uploads/$path", "$up/years/$year.jpg", 1200)) {
        echo "Aasta $year pilti ei saanud.\n";
    }
}

$saved  = $db->query("SELECT id, video_path, poster_path FROM films")->fetchAll(PDO::FETCH_UNIQUE);
$update = $db->prepare('UPDATE films SET video_path = ?, poster_path = ? WHERE id = ?');
$noVideo = $noPicture = [];
$found = 0;

foreach ($films as $i => $f) {
    $video   = $saved[$f['id']]['video_path'];
    $picture = $saved[$f['id']]['poster_path'];
    if ($video && $picture) {
        $found++;
        continue;
    }
    if (!$video) {
        $video = vimeo_link($site, $f['id'], $answer) ?? '';
    }
    if ($video) {
        $found++;
    } else {
        $noVideo[] = $f['title'];
        if ($found === 0 && count($noVideo) === 5) {
            file_put_contents(__DIR__ . '/viga.txt', "Film $f[id]\n" . var_export($answer, true));
            exit("Vimeo linke ei leitud. Saada fail app/viga.txt Claude'ile.\n");
        }
    }
    if (!$picture && save_picture($f['image'], "$up/posters/$f[id].jpg", 640)) {
        $picture = "posters/$f[id].jpg";
    }
    if (!$picture) {
        $noPicture[] = $f['title'];
    }
    $update->execute([$video, $picture, $f['id']]);
    printf("%d/%d %s\n", $i + 1, count($films), $f['title']);
    usleep(200000);
}

echo "\nValmis. Videoga filme: $found/" . count($films) . "\n";
echo $noVideo ? 'Video puudub: ' . implode(', ', $noVideo) . "\n" : '';
echo $noPicture ? 'Pilt puudub: ' . implode(', ', $noPicture) . "\n" : '';
