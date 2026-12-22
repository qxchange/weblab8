<?php
require __DIR__ . '/common.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$media = $_GET['media'] ?? null;
$database = db();

if ($media !== null) {
    if (!$id || !in_array($media, ['thumb', 'original'], true)) {
        http_response_code(404);
        exit;
    }
    $column = $media === 'thumb' ? 'thumbnail' : 'original';
    $query = $database->prepare('SELECT ' . $column . ' AS bytes, mime FROM photos WHERE id = ?');
    $query->execute([$id]);
    $image = $query->fetch();
    if (!$image) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . ($media === 'thumb' ? 'image/jpeg' : $image['mime']));
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . strlen($image['bytes']));
    header('Cache-Control: private, max-age=3600');
    echo $image['bytes'];
    exit;
}

header('Cache-Control: no-store');
$photo = false;
if ($id) {
    $query = $database->prepare('SELECT p.id, p.title, p.width, p.height, a.name, a.city
        FROM photos p JOIN authors a ON a.id = p.author_id WHERE p.id = ?');
    $query->execute([$id]);
    $photo = $query->fetch();
    if ($photo) {
        $counter = $database->prepare('UPDATE photos SET views = views + 1 WHERE id = ? RETURNING views');
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $counter->execute([$id]);
        } else {
            $counter = $database->prepare('SELECT views FROM photos WHERE id = ?');
            $counter->execute([$id]);
        }
        $photo['views'] = (int) $counter->fetchColumn();
        $counter->closeCursor();
    }
}
if (!$photo) {
    http_response_code(404);
    pageStart('Снимок не найден', 'photo');
    echo '<div class="intro"><h1>Снимок не найден</h1><a href="index.php">← К галерее</a></div>';
    pageEnd();
    exit;
}
pageStart($photo['title'], 'photo');
?>
<div class="detail-title">
  <a class="back" href="index.php">← К галерее</a>
  <h1><?= h($photo['title']) ?></h1>
</div>
<figure class="detail">
  <a href="photo.php?id=<?= h($id) ?>&amp;media=original" target="_blank" rel="noopener" aria-label="Открыть файл изображения в новой вкладке">
    <img src="photo.php?id=<?= h($id) ?>&amp;media=original" alt="<?= h($photo['title']) ?>" width="<?= h($photo['width']) ?>" height="<?= h($photo['height']) ?>">
  </a>
  <figcaption class="meta">
    <div><strong><?= h($photo['name']) ?></strong><?= $photo['city'] !== '' ? ' · ' . h($photo['city']) : '' ?></div>
    <div><?= h($photo['width']) ?> × <?= h($photo['height']) ?> · Просмотры: <strong id="view-count"><?= h($photo['views']) ?></strong></div>
  </figcaption>
</figure>
<?php pageEnd(); ?>
