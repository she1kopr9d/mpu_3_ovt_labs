<?php
$pageTitle = 'Термины — Кофейня «Аромат»';
$pageSlug = 'index';
include 'db.php';
include 'header.php';
$result = mysqli_query($mysql, 'SELECT * FROM terms ORDER BY id');
if (!$result) die('Ошибка запроса: ' . mysqli_error($mysql));
?>
            <h1 class="page-title">Кофейные термины</h1>
            <div class="lab5-actions">
                <a href="add.php" class="btn">Добавить термин</a>
            </div>
            <section class="lab5-section">
                <h2 class="section__title">Таблица терминов</h2>
                <table class="menu-table">
                    <thead>
                        <tr>
                            <th>Термин</th>
                            <th>Определение</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['definition']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </section>
            <?php mysqli_data_seek($result, 0); ?>
            <section class="lab5-section">
                <h2 class="section__title">Иллюстрации</h2>
                <div class="terms-grid">
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <div class="term-card">
                            <img class="term-card__img"
                                src="5/images/terms/<?php echo htmlspecialchars($row['img']); ?>"
                                alt="<?php echo htmlspecialchars($row['name']); ?>"
                                title="<?php echo htmlspecialchars($row['name']); ?>">
                            <p class="term-card__name"><?php echo htmlspecialchars($row['name']); ?></p>
                        </div>
                    <?php endwhile; ?>
                </div>
            </section>
            <?php mysqli_close($mysql); ?>
        </main>
    </body>
</html>