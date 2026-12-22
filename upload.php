<?php
require __DIR__ . '/common.php';
session_start();
$_SESSION['upload_token'] ??= bin2hex(random_bytes(32));
$error = '';
$fields = ['title' => '', 'name' => '', 'city' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $key => $unused) {
        $value = $_POST[$key] ?? '';
        $fields[$key] = is_string($value) ? trim($value) : '';
    }
    try {
        $file = $_FILES['image'] ?? [];
        if (!isset($file['error']) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > MAX_FILE) {
            throw new InvalidArgumentException('Файл превышает лимит загрузки.');
        }
        $token = $_POST['token'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['upload_token'], $token)) {
            throw new InvalidArgumentException('Обновите страницу и повторите загрузку.');
        }
        if ($fields['title'] === '' || $fields['name'] === '') {
            throw new InvalidArgumentException('Введите название снимка и имя.');
        }
        foreach ($fields as $value) {
            if (preg_match('/^.{0,80}$/usD', $value) !== 1) {
                throw new InvalidArgumentException('В каждом поле допускается до 80 символов.');
            }
        }
        $path = $file['tmp_name'] ?? null;
        $status = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($status === UPLOAD_ERR_INI_SIZE || $status === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException('Размер изображения превышает лимит загрузки.');
        }
        if ($status !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)) {
            throw new InvalidArgumentException('Выберите файл изображения.');
        }
        $size = filesize($path);
        if (!$size || $size > MAX_FILE) {
            throw new InvalidArgumentException('Размер изображения должен быть от 1 байта до 5 МБ.');
        }
        $bytes = file_get_contents($path);
        if ($bytes === false) {
            throw new RuntimeException('Не удалось прочитать файл.');
        }
        $image = imageData($bytes);
        $database = db();
        $database->beginTransaction();
        try {
            $author = saveAuthor($database, $fields['name'], $fields['city']);
            $id = savePhoto($database, $author, $fields['title'], $image);
            $database->commit();
        } catch (Throwable $failure) {
            $database->rollBack();
            throw $failure;
        }
        header('Location: index.php?uploaded=1#photo-' . $id, true, 303);
        exit;
    } catch (InvalidArgumentException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
    } catch (Throwable $failure) {
        error_log((string) $failure);
        http_response_code(500);
        $error = 'Не удалось сохранить снимок. Попробуйте ещё раз.';
    }
}

pageStart('Добавить фотографию', 'upload');
?>
<div class="upload-layout">
  <div class="detail-title">
    <a class="back" href="index.php">← К галерее</a><h1>Добавить фотографию</h1>
    <p>Название снимка и данные загрузившего отобразятся в карточке фотографии.</p>
  </div>
  <form class="upload-form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="token" value="<?= h($_SESSION['upload_token']) ?>">
    <?php if ($error !== ''): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <label>Название фотографии<input name="title" maxlength="80" value="<?= h($fields['title']) ?>" required></label>
    <label>Имя загрузившего<input name="name" autocomplete="name" maxlength="80" value="<?= h($fields['name']) ?>" required></label>
    <label>Город (необязательно)<input name="city" autocomplete="address-level2" maxlength="80" value="<?= h($fields['city']) ?>"></label>
    <label>Изображение<input type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="hint" required></label>
    <p id="hint">JPEG, PNG или WebP · до 5 МБ и 16 мегапикселей</p>
    <button class="cta" type="submit">Загрузить фотографию <span aria-hidden="true">↗</span></button>
  </form>
</div>
<?php pageEnd(); ?>
