<?php
$pageTitle = 'Добавить термин — Кофейня «Аромат»';
$pageSlug = 'add';
include 'header.php';
?>
            <h1 class="page-title">Добавить термин</h1>
            <form class="feedback-form" action="save.php" method="POST" enctype="multipart/form-data">
                <div class="form-row">
                    <label class="form-row__label" for="name">Термин</label>
                    <input class="form-row__input" type="text" id="name" name="name"
                        placeholder="Например, Фраппе" required>
                </div>
                <div class="form-row">
                    <label class="form-row__label" for="definition">Определение</label>
                    <textarea class="form-row__input" id="definition" name="definition"
                            rows="4" placeholder="Опишите, что это за кофе" required></textarea>
                </div>
                <div class="form-row">
                    <label class="form-row__label" for="img">Картинка</label>
                    <input class="form-row__input" type="file" id="img" name="img"
                        accept="image/jpeg,image/png,image/gif,image/webp" required>
                </div>
                <div class="form-row--submit">
                    <button type="submit" class="btn">Сохранить</button>
                </div>
            </form>
            <p class="lab5-back"><a href="index.php">← Назад к списку</a></p>
        </main>
    </body>
</html>