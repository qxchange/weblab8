<?php
declare(strict_types=1);

const MAX_FILE = 5 * 1024 * 1024;
const MAX_PIXELS = 16_000_000;
const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

function h(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function db(): PDO
{
    static $db;
    if ($db) {
        return $db;
    }
    $path = getenv('GALLERY_DB') ?: sys_get_temp_dir() . DIRECTORY_SEPARATOR
        . 'lab8-saenko-' . substr(hash('sha256', __DIR__), 0, 16) . '.sqlite';
    $database = new PDO('sqlite:' . $path);
    $database->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $database->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;');
    $database->exec(file_get_contents(__DIR__ . '/schema.sql'));
    seed($database);
    return $db = $database;
}

function imageData(string $original): array
{
    $info = @getimagesizefromstring($original);
    if (!$info || !in_array($info['mime'], TYPES, true)) {
        throw new InvalidArgumentException('Выберите изображение в формате JPEG, PNG или WebP.');
    }
    [$width, $height] = $info;
    if ($width < 1 || $height < 1 || $width * $height > MAX_PIXELS) {
        throw new InvalidArgumentException('Разрешение изображения не должно превышать 16 мегапикселей.');
    }
    $source = @imagecreatefromstring($original);
    if (!$source) {
        throw new InvalidArgumentException('Файл изображения повреждён.');
    }
    $scale = min(1, 640 / max($width, $height));
    $thumbWidth = max(1, (int) round($width * $scale));
    $thumbHeight = max(1, (int) round($height * $scale));
    $thumbnail = imagecreatetruecolor($thumbWidth, $thumbHeight);
    imagefill($thumbnail, 0, 0, imagecolorallocate($thumbnail, 238, 236, 228));
    imagecopyresampled($thumbnail, $source, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);
    ob_start();
    $encoded = imagejpeg($thumbnail, null, 86);
    $jpeg = ob_get_clean();
    if (!$encoded || !$jpeg) {
        throw new RuntimeException('Не удалось создать миниатюру.');
    }
    return ['mime' => $info['mime'], 'width' => $width, 'height' => $height, 'original' => $original, 'thumbnail' => $jpeg];
}

function saveAuthor(PDO $db, string $name, string $city): int
{
    $query = $db->prepare('INSERT INTO authors (name, city) VALUES (?, ?)');
    $query->execute([$name, $city]);
    return (int) $db->lastInsertId();
}

function savePhoto(PDO $db, int $author, string $title, array $image, ?string $seed = null): int
{
    $query = $db->prepare('INSERT INTO photos (author_id, title, mime, width, height, original, thumbnail, seed_key)
        VALUES (:author, :title, :mime, :width, :height, :original, :thumbnail, :seed)');
    $query->bindValue(':author', $author, PDO::PARAM_INT);
    $query->bindValue(':title', $title);
    $query->bindValue(':mime', $image['mime']);
    $query->bindValue(':width', $image['width'], PDO::PARAM_INT);
    $query->bindValue(':height', $image['height'], PDO::PARAM_INT);
    $query->bindValue(':original', $image['original'], PDO::PARAM_LOB);
    $query->bindValue(':thumbnail', $image['thumbnail'], PDO::PARAM_LOB);
    $query->bindValue(':seed', $seed, $seed === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $query->execute();
    return (int) $db->lastInsertId();
}

function seed(PDO $db): void
{
    $exists = "SELECT 1 FROM photos WHERE seed_key = 'dune'";
    if ($db->query($exists)->fetchColumn()) {
        return;
    }
    $db->exec('BEGIN IMMEDIATE');
    try {
        if (!$db->query($exists)->fetchColumn()) {
            $author = saveAuthor($db, 'Саенко Никита', '');
            foreach (['bmw' => 'BMW на осенней дороге', 'mustang' => 'Ford Mustang', 'dune' => 'Кадр из «Дюны»'] as $name => $title) {
                $photo = file_get_contents(__DIR__ . '/seed/' . $name . '.png');
                savePhoto($db, $author, $title, imageData($photo), $name);
            }
        }
        $db->exec('COMMIT');
    } catch (Throwable $error) {
        $db->exec('ROLLBACK');
        throw $error;
    }
}

function pageStart(string $title, string $page): void
{
    ?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> · Кадр</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="mast"><div class="wrap top">
    <a class="brand" href="index.php"><span aria-hidden="true">К</span> Кадр</a>
    <nav aria-label="Главное меню">
      <a href="index.php"<?= $page === 'index' ? ' aria-current="page"' : '' ?>>Галерея</a>
      <a class="cta" href="upload.php"<?= $page === 'upload' ? ' aria-current="page"' : '' ?>>Добавить фото <span aria-hidden="true">↗</span></a>
    </nav>
  </div></header>
  <main class="wrap">
    <?php
}

function pageEnd(): void
{
    ?>
  </main>
  <footer class="wrap footer">Саенко Никита · Лабораторная работа № 8</footer>
</body>
</html>
    <?php
}

