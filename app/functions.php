<?php
function e($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function filter(string $name): string
{
    $value = $_GET[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function film_count(int $n): string
{
    return $n . ($n === 1 ? ' lühifilm' : ' lühifilmi');
}

function year_image(int $year): ?string
{
    foreach (['jpg', 'png', 'webp'] as $ext) {
        $path = "uploads/years/$year.$ext";
        if (is_file(__DIR__ . "/../public/$path")) {
            return $path;
        }
    }
    return null;
}

function vimeo_player(string $path): ?string
{
    if (!preg_match('~^https://vimeo\.com/(\d+)(?:/(\w+))?~', $path, $m)) {
        return null;
    }
    return "https://player.vimeo.com/video/$m[1]" . (isset($m[2]) ? "?h=$m[2]" : '');
}

function clean_vimeo_link(string $link): ?string
{
    if (!preg_match('~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d+)(?:/([0-9a-f]+)|\?(?:.*&)?h=([0-9a-f]+))?~', trim($link), $m)) {
        return null;
    }
    $code = ($m[2] ?? '') ?: ($m[3] ?? '');
    return "https://vimeo.com/$m[1]" . ($code ? "/$code" : '');
}

function shrink_picture(string $data, string $file, int $maxWidth): bool
{
    $size = @getimagesizefromstring($data);
    if (!$size || $size[0] * $size[1] > 40_000_000) {
        return false;
    }
    ini_set('memory_limit', '512M');
    $old = @imagecreatefromstring($data);
    if (!$old) {
        return false;
    }
    $w   = min($maxWidth, imagesx($old));
    $h   = max(1, (int) round(imagesy($old) * $w / imagesx($old)));
    $new = imagecreatetruecolor($w, $h);
    imagefill($new, 0, 0, imagecolorallocate($new, 255, 255, 255));
    imagecopyresampled($new, $old, 0, 0, 0, 0, $w, $h, imagesx($old), imagesy($old));
    @mkdir(dirname($file), 0777, true);
    return @imagejpeg($new, $file, 82);
}

const STATUSES = [
    'submitted'        => 'Esitatud',
    'under_evaluation' => 'Hindamisel',
    'published'        => 'Avaldatud',
];
const FESTIVAL_YEAR = 2027;
const CAMPUSES = ['Kesklinn', 'Lasnamäe', 'Mustamäe'];

const GENRE_NAMES = [
    'Animafilm'          => ['Animafilmid', 'animafilm', 'animafilmi'],
    'Dokumentaalfilm'    => ['Dokumentaalfilmid', 'dokumentaalfilm', 'dokumentaalfilmi'],
    'Mängufilmid'        => ['Mängufilmid', 'mängufilm', 'mängufilmi'],
    'Sketši'             => ['Sketšid', 'sketš', 'sketši'],
    'Muusikavideot'      => ['Muusikavideod', 'muusikavideo', 'muusikavideot'],
    'Tudengifilmi'       => ['Tudengifilmid', 'tudengifilm', 'tudengifilmi'],
    'Seriaal'            => ['Seriaalid', 'seriaal', 'seriaali'],
    'Oskuste aasta tööd' => ['Oskuste aasta tööd', 'töö', 'tööd'],
];

function genre_title(string $genre): string
{
    return GENRE_NAMES[$genre][0] ?? $genre;
}

function genre_count(string $genre, int $n): string
{
    [, $one, $many] = GENRE_NAMES[$genre] ?? ['', 'film', 'filmi'];
    return "$n " . ($n === 1 ? $one : $many);
}

function genre_tag(string $genre): string
{
    return $genre === 'Sketši' ? 'Sketš' : $genre;
}

function asset(string $file): string
{
    return $file . '?v=' . filemtime(__DIR__ . "/../public/$file");
}
