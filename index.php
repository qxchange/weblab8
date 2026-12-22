<?php
require __DIR__ . '/common.php';
$photos = db()->query('SELECT p.id, p.title, p.views, a.name FROM photos p
    JOIN authors a ON a.id = p.author_id ORDER BY p.views DESC, p.id DESC')->fetchAll();
pageStart('Галерея кадров', 'index');
?>
<div class="intro">
  <div><p class="eyebrow">Лабораторная работа № 8 · Саенко Никита</p><h1>Галерея кадров</h1></div>
  <p>Фотографии расположены по числу просмотров. Откройте карточку, чтобы увидеть снимок в полном размере.</p>
</div>
<?php if (isset($_GET['uploaded'])): ?><p class="success" role="status">Фотография добавлена.</p><?php endif; ?>
<div class="grid">
  <?php foreach ($photos as $photo): ?>
    <article class="card" id="photo-<?= h($photo['id']) ?>">
      <a href="photo.php?id=<?= h($photo['id']) ?>">
        <img src="photo.php?id=<?= h($photo['id']) ?>&amp;media=thumb" alt="" width="640" height="460">
        <div class="card-body"><div><h2><?= h($photo['title']) ?></h2><p><?= h($photo['name']) ?></p></div><span class="views" aria-label="Просмотры: <?= h($photo['views']) ?>">◉ <?= h($photo['views']) ?></span></div>
      </a>
    </article>
  <?php endforeach; ?>
</div>
<?php pageEnd(); ?>

