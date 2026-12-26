<?php
$pageTitle = 'Результат — Кофейня «Аромат»';
include 'db.php';
include 'header.php';

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$definition = isset($_POST['definition']) ? trim($_POST['definition']) : '';
$saved = false;
$error = '';
$img = '';
$uploadError = '';

if (!isset($_FILES['img']) || $_FILES['img']['error'] === UPLOAD_ERR_NO_FILE) {
    $uploadError = 'Файл не выбран';
} elseif ($_FILES['img']['error'] !== UPLOAD_ERR_OK) {
    $uploadError = 'Ошибка загрузки (код ' . $_FILES['img']['error'] . ')';
} else {
    $file = $_FILES['img'];
    $maxSize = 5 * 1024 * 1024;
    $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = @mime_content_type($file['tmp_name']);

    if ($file['size'] > $maxSize) {
        $uploadError = 'Файл больше 5 МБ';
    } elseif (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
        $uploadError = 'Недопустимый тип файла. Разрешены: JPG, PNG, GIF, WEBP';
    } else {
        $uploadDir = __DIR__ . '/images/terms/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $newName = uniqid('term_', true) . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
            $img = $newName;
        } else {
            $uploadError = 'Не удалось сохранить файл на сервере';
        }
    }
}

if ($name === '' || $definition === '') {
    $error = 'Поля «Термин» и «Определение» обязательны';
} elseif ($uploadError !== '') {
    $error = $uploadError;
} else {
    $name_esc = mysqli_real_escape_string($mysql, $name);
    $definition_esc = mysqli_real_escape_string($mysql, $definition);
    $img_esc = mysqli_real_escape_string($mysql, $img);

    $sql = "INSERT INTO terms (name, definition, img)
            VALUES ('$name_esc', '$definition_esc', '$img_esc')";
    if (mysqli_query($mysql, $sql)) {
        $saved = true;
    } else {
        $error = 'Ошибка запроса: ' . mysqli_error($mysql);
    }
}

mysqli_close($mysql);
?>
            <div class="response">
                <?php if ($saved): ?>
                    <p>Данные успешно занесены в БД.</p>
                    <p>Добавленный термин: <strong><?php echo htmlspecialchars($name); ?></strong></p>
                    <p><img src="images/terms/<?php echo htmlspecialchars($img); ?>"
                            alt="<?php echo htmlspecialchars($name); ?>"
                            style="max-width:200px;border-radius:8px;"></p>
                <?php else: ?>
                    <p class="login-form__error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
                <a class="btn" href="index.php">Вернуться на главную</a>
            </div>
        </main>
    </body>
</html>