<?php
declare(strict_types=1);

$requestedLayout = $_GET['html_type'] ?? 'table';
$layout = is_string($requestedLayout) ? $requestedLayout : 'table';
if (!in_array($layout, ['table', 'block'], true)) {
    $layout = 'table';
}

$requestedContent = $_GET['content'] ?? 'all';
$content = is_string($requestedContent) ? $requestedContent : 'all';
$isValidNumber = ctype_digit((string) $content)
    && (int) $content >= 2
    && (int) $content <= 9;

if ($content !== 'all' && !$isValidNumber) {
    $content = 'all';
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function numberLink(int $number): string
{
    if ($number < 2 || $number > 9) {
        return (string) $number;
    }

    return '<a href="?content=' . $number . '">' . $number . '</a>';
}

function equation(int $left, int $right): string
{
    $result = $left * $right;

    return numberLink($left)
        . ' × '
        . numberLink($right)
        . ' = '
        . numberLink($result);
}

function renderLayoutMenu(string $currentLayout, string $content): void
{
    $options = [
        'table' => 'Табличная вёрстка',
        'block' => 'Блочная вёрстка',
    ];

    echo '<nav class="menu" aria-label="Тип вёрстки">';
    echo '<span class="menu__label">Тип вёрстки</span>';

    foreach ($options as $value => $label) {
        $url = '?html_type=' . $value . '&content=' . rawurlencode($content);
        $selected = $value === $currentLayout;
        $class = $selected ? 'menu__link is-selected' : 'menu__link';
        $current = $selected ? ' aria-current="page"' : '';

        echo '<a class="' . $class . '" href="' . $url . '"' . $current . '>';
        echo escapeHtml($label);
        echo '</a>';
    }

    echo '</nav>';
}

function renderContentMenu(string $content, string $layout): void
{
    echo '<nav class="menu" aria-label="Содержимое таблицы">';
    echo '<span class="menu__label">Показать</span>';

    $options = ['all' => 'Всё'];
    for ($number = 2; $number <= 9; $number++) {
        $options[(string) $number] = (string) $number;
    }

    foreach ($options as $value => $label) {
        $url = '?html_type=' . $layout . '&content=' . $value;
        $selected = $value === $content;
        $class = $selected ? 'menu__link is-selected' : 'menu__link';
        $current = $selected ? ' aria-current="page"' : '';

        echo '<a class="' . $class . '" href="' . $url . '"' . $current . '>';
        echo escapeHtml($label);
        echo '</a>';
    }

    echo '</nav>';
}

function renderColumn(int $number, string $layout): void
{
    if ($layout === 'table') {
        echo '<table class="multiplication multiplication--column">';
        echo '<tbody>';

        for ($factor = 2; $factor <= 9; $factor++) {
            echo '<tr><td>' . equation($number, $factor) . '</td></tr>';
        }

        echo '</tbody></table>';
        return;
    }

    echo '<div class="equation-list equation-list--column">';
    for ($factor = 2; $factor <= 9; $factor++) {
        echo '<div class="equation">' . equation($number, $factor) . '</div>';
    }
    echo '</div>';
}

function renderAll(string $layout): void
{
    if ($layout === 'table') {
        echo '<table class="multiplication multiplication--all">';
        echo '<tbody>';

        for ($left = 2; $left <= 9; $left++) {
            echo '<tr>';
            for ($right = 2; $right <= 9; $right++) {
                echo '<td>' . equation($left, $right) . '</td>';
            }
            echo '</tr>';
        }

        echo '</tbody></table>';
        return;
    }

    echo '<div class="equation-grid">';
    for ($left = 2; $left <= 9; $left++) {
        for ($right = 2; $right <= 9; $right++) {
            echo '<div class="equation">' . equation($left, $right) . '</div>';
        }
    }
    echo '</div>';
}

$heading = $content === 'all'
    ? 'Таблица умножения'
    : 'Столбец умножения на ' . $content;
$layoutLabel = $layout === 'table' ? 'табличная' : 'блочная';
$contentLabel = $content === 'all' ? 'вся таблица' : 'множитель ' . $content;
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ЛР11 — динамическая таблица умножения</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="site-header">
        <div class="site-header__inner">
            <p class="site-header__meta">Московский политех · Коноплев А.П. · 251-361</p>
            <h1>Лабораторная работа № 11</h1>
            <p class="site-header__subtitle">Динамическая генерация содержимого на PHP</p>
        </div>
    </header>

    <main class="page-card">
        <section class="controls" aria-label="Настройки таблицы">
            <?php renderLayoutMenu($layout, (string) $content); ?>
            <?php renderContentMenu((string) $content, $layout); ?>
        </section>

        <section class="result" aria-labelledby="result-heading">
            <div class="result__heading">
                <p class="eyebrow">Результат генерации</p>
                <h2 id="result-heading"><?= escapeHtml($heading) ?></h2>
            </div>

            <?php if ($content === 'all'): ?>
                <?php renderAll($layout); ?>
            <?php else: ?>
                <?php renderColumn((int) $content, $layout); ?>
            <?php endif; ?>
        </section>

        <p class="hint">Нажми на число от 2 до 9, чтобы открыть таблицу для этого множителя.</p>
    </main>

    <footer class="site-footer">
        <span><?= escapeHtml($layoutLabel) ?> вёрстка</span>
        <span class="site-footer__separator" aria-hidden="true">·</span>
        <span><?= escapeHtml($contentLabel) ?></span>
        <span class="site-footer__separator" aria-hidden="true">·</span>
        <time><?= date('d.m.Y H:i:s') ?></time>
    </footer>
</body>
</html>
