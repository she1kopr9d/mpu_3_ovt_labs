<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Факты о кошках · ЛР8</title>
    <link rel="stylesheet" href="static/styles.css">
    <script defer src="static/main.js"></script>
</head>
<body>
<header><img src="static/images/cat_white.png" alt="">Факты о кошках</header>
<main>
    <form role="search">
        <div class="field">
            <input type="search" aria-label="Поиск фактов" placeholder="Поиск на английском, например milk" maxlength="100" autocomplete="off">
            <div class="suggestions"></div>
        </div>
        <button>Найти</button>
    </form>
    <div class="notice" hidden>
        <span></span>
        <button type="button">Повторить запрос к API</button>
    </div>
    <div class="toolbar">
        <label>Записей на странице
            <select>
                <?php foreach ([5, 10, 15, 20, 25, 50, 100] as $size): ?>
                    <option <?= $size === 10 ? 'selected' : '' ?>><?= $size ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <span role="status"></span>
    </div>
    <section aria-label="Факты"></section>
    <nav aria-label="Страницы"></nav>
</main>
</body>
</html>
