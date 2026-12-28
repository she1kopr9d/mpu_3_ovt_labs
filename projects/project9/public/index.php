<?php
declare(strict_types=1);

$start = filter_input(INPUT_GET, 'start', FILTER_VALIDATE_FLOAT);
$step = filter_input(INPUT_GET, 'step', FILTER_VALIDATE_FLOAT);
$count = filter_input(INPUT_GET, 'count', FILTER_VALIDATE_INT);
$low = filter_input(INPUT_GET, 'low', FILTER_VALIDATE_FLOAT);
$high = filter_input(INPUT_GET, 'high', FILTER_VALIDATE_FLOAT);

$start = $start === false || $start === null ? 0.0 : $start;
$step = $step === false || $step === null ? 1.0 : $step;
$count = $count === false || $count === null ? 30 : max(1, min(200, $count));
$low = $low === false || $low === null ? -1000.0 : $low;
$high = $high === false || $high === null ? 2000.0 : $high;

$cycleOptions = ['for' => 'for', 'while' => 'while', 'do' => 'do…while'];
$cycleValue = $_GET['cycle'] ?? 'for';
$cycle = is_string($cycleValue) && isset($cycleOptions[$cycleValue]) ? $cycleValue : 'for';

$viewOptions = [
    'A' => 'Строки',
    'B' => 'Маркированный список',
    'C' => 'Нумерованный список',
    'D' => 'Таблица',
    'E' => 'Блоки',
];
$viewValue = $_GET['view'] ?? 'D';
$view = is_string($viewValue) && isset($viewOptions[$viewValue]) ? $viewValue : 'D';

function calculate(float $x): ?float
{
    if ($x <= 10) {
        if (abs($x) < 1e-12) {
            return null;
        }

        return 3 / $x + $x / 3 - 5;
    }

    if ($x < 20) {
        return ($x - 7) * $x / 8;
    }

    return 3 * $x + 2;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatted(?float $value): string
{
    return $value === null ? 'error' : number_format($value, 3, '.', '');
}

function renderRows(array $rows, string $view): void
{
    if ($view === 'A') {
        foreach ($rows as $row) {
            echo 'f(' . formatted($row['x']) . ') = ' . formatted($row['y']) . '<br>';
        }
        return;
    }

    if ($view === 'D') {
        echo '<div class="table-scroll"><table><thead><tr>';
        echo '<th scope="col">№</th><th scope="col">x</th><th scope="col">f(x)</th>';
        echo '</tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr><td>' . $row['i'] . '</td><td>' . formatted($row['x']) . '</td>';
            echo '<td>' . formatted($row['y']) . '</td></tr>';
        }
        echo '</tbody></table></div>';
        return;
    }

    if ($view === 'E') {
        echo '<div class="result-blocks">';
        foreach ($rows as $row) {
            echo '<div class="result-block">f(' . formatted($row['x']) . ') = ';
            echo formatted($row['y']) . '</div>';
        }
        echo '</div>';
        return;
    }

    $tag = $view === 'C' ? 'ol' : 'ul';
    echo '<' . $tag . ' class="result-list">';
    foreach ($rows as $row) {
        echo '<li>f(' . formatted($row['x']) . ') = ' . formatted($row['y']) . '</li>';
    }
    echo '</' . $tag . '>';
}

$inputError = '';
if ($step == 0.0) {
    $inputError = 'Шаг изменения x не может быть равен нулю.';
} elseif ($low > $high) {
    $inputError = 'Нижняя граница f(x) должна быть меньше верхней.';
}

$rows = [];
$values = [];
$index = 0;
$append = static function (int $index) use (&$rows, &$values, $start, $step, $low, $high): bool {
    $x = $start + $index * $step;
    $y = calculate($x);

    if ($y !== null && ($y < $low || $y >= $high)) {
        return false;
    }

    $rows[] = ['i' => $index + 1, 'x' => $x, 'y' => $y];
    if ($y !== null) {
        $values[] = $y;
    }
    return true;
};

if ($inputError === '') {
    if ($cycle === 'for') {
        for ($index = 0; $index < $count; $index++) {
            if (!$append($index)) {
                break;
            }
        }
    } elseif ($cycle === 'while') {
        while ($index < $count) {
            if (!$append($index)) {
                break;
            }
            $index++;
        }
    } else {
        do {
            $keepGoing = $append($index);
            $index++;
        } while ($keepGoing && $index < $count);
    }
}

$stats = null;
if ($values !== []) {
    $stats = [
        'min' => min($values),
        'max' => max($values),
        'sum' => array_sum($values),
        'average' => array_sum($values) / count($values),
        'count' => count($values),
    ];
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ЛР9 · Коноплев А.П. · 251-361 · вариант 10</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <img class="logo" src="assets/logo.svg" alt="Московский политех">
        <div>
            <p class="eyebrow">Московский политех · 251-361</p>
            <h1>Лабораторная работа № 9</h1>
            <p class="subtitle">Циклы, условия и табулирование · вариант 10</p>
        </div>
        <span class="variant-badge">ВАРИАНТ 10</span>
    </div>
</header>

<main>
    <section class="intro">
        <p class="eyebrow">Численный эксперимент</p>
        <h2>Исследование кусочной функции</h2>
        <p>Меняй начальное значение, шаг и способ вывода. Сравни три типа циклов на одной задаче.</p>
    </section>

    <section class="formula-card" aria-labelledby="formula-title">
        <div>
            <p class="eyebrow">Формула варианта</p>
            <h2 id="formula-title">f(x)</h2>
        </div>
        <div class="formula-cases">
            <div><span>3/x + x/3 − 5</span><small>при x ≤ 10, x ≠ 0</small></div>
            <div><span>(x − 7) · x/8</span><small>при 10 &lt; x &lt; 20</small></div>
            <div><span>3x + 2</span><small>при x ≥ 20</small></div>
        </div>
        <p class="formula-note">При x = 0 первое выражение не определено, поэтому выводится error.</p>
    </section>

    <section class="panel" aria-labelledby="settings-title">
        <div class="section-heading">
            <div><p class="eyebrow">Настройки расчёта</p><h2 id="settings-title">Задай диапазон и формат</h2></div>
            <span class="step-mark">01 / 02</span>
        </div>
        <form method="get" action="">
            <label>Начальное x<input name="start" type="number" step="any" value="<?= h((string) $start) ?>"></label>
            <label>Шаг<input name="step" type="number" step="any" value="<?= h((string) $step) ?>"></label>
            <label>Максимум итераций<input name="count" type="number" min="1" max="200" value="<?= $count ?>"></label>
            <label>Минимум f(x)<input name="low" type="number" step="any" value="<?= h((string) $low) ?>"></label>
            <label>Максимум f(x)<input name="high" type="number" step="any" value="<?= h((string) $high) ?>"></label>
            <label>Тип цикла<select name="cycle"><?php foreach ($cycleOptions as $key => $label): ?><option value="<?= h($key) ?>" <?= $cycle === $key ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
            <label>Представление<select name="view"><?php foreach ($viewOptions as $key => $label): ?><option value="<?= h($key) ?>" <?= $view === $key ? 'selected' : '' ?>><?= h($key . ' · ' . $label) ?></option><?php endforeach; ?></select></label>
            <button type="submit">Построить таблицу</button>
        </form>
    </section>

    <?php if ($inputError !== ''): ?>
        <p class="error-message" role="alert"><?= h($inputError) ?></p>
    <?php endif; ?>

    <section class="panel results-panel" aria-labelledby="results-title">
        <div class="section-heading">
            <div><p class="eyebrow">Результаты вычислений</p><h2 id="results-title">Таблица значений</h2></div>
            <span class="result-count"><?= count($rows) ?> строк</span>
        </div>
        <?php if ($rows === [] && $inputError === ''): ?>
            <p class="empty-state">Для заданных условий значения не попали в диапазон.</p>
        <?php else: ?>
            <?php renderRows($rows, $view); ?>
        <?php endif; ?>
    </section>

    <section class="stats-grid" aria-label="Статистика вычислений">
        <?php foreach (['min' => 'Минимум', 'max' => 'Максимум', 'average' => 'Среднее', 'sum' => 'Сумма'] as $key => $label): ?>
            <article class="stat-card"><span><?= h($label) ?></span><strong><?= $stats === null ? '—' : formatted($stats[$key]) ?></strong></article>
        <?php endforeach; ?>
        <p class="stats-note">В статистику вошли <?= $stats['count'] ?? 0 ?> вычисленных значения. Строки error в неё не включаются.</p>
    </section>
</main>

<footer class="site-footer">
    <span>Вывод: <?= h($view . ' · ' . $viewOptions[$view]) ?></span>
    <span>Цикл: <?= h($cycleOptions[$cycle]) ?></span>
    <span>ЛР9 · вариант 10</span>
</footer>
</body>
</html>
