<?php
declare(strict_types=1);

$text = isset($_POST['text']) && is_string($_POST['text']) ? $_POST['text'] : '';

function esc(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function chars(string $s): array
{
    $a = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY);
    return $a === false ? [] : $a;
}

$all = chars($text);
$letters = [];
$upper = 0;
$lower = 0;
$punct = 0;
$digits = 0;
$spaces = 0;
$freq = [];
$freqChar = [];

foreach ($all as $ch) {
    if (preg_match('/^\p{L}$/u', $ch)) {
        $letters[] = $ch;
        if (mb_strtolower($ch, 'UTF-8') === $ch) {
            $lower++;
        } else {
            $upper++;
        }
    }
    if (preg_match('/^\p{P}$/u', $ch)) {
        $punct++;
    }
    if (preg_match('/^\p{N}$/u', $ch)) {
        $digits++;
    }
    if ($ch === ' ') {
        $spaces++;
    }
    $visible = $ch === "\n"
        ? '↵ (перенос)'
        : ($ch === "\r"
            ? '↵ (CR)'
            : ($ch === "\t"
                ? '⇥ (табуляция)'
                : ($ch === ' '
                    ? '␠ (пробел)'
                    : $ch)));
    $freqChar[$visible] = ($freqChar[$visible] ?? 0) + 1;
    $frequencyKey = mb_strtolower($ch, 'UTF-8');
    $frequencyLabel = $frequencyKey === "\n"
        ? '↵ (перенос)'
        : ($frequencyKey === "\r"
            ? '↵ (CR)'
            : ($frequencyKey === "\t"
                ? '⇥ (табуляция)'
                : ($frequencyKey === ' '
                    ? '␠ (пробел)'
                    : $frequencyKey)));
    $freq[$frequencyLabel] = ($freq[$frequencyLabel] ?? 0) + 1;
}

$words = [];
preg_match_all('/[\p{L}\p{N}]+(?:[-‐‑][\p{L}\p{N}]+)*/u', $text, $matches);

foreach ($matches[0] as $w) {
    $key = mb_strtolower($w, 'UTF-8');
    $words[$key] = ($words[$key] ?? 0) + 1;
}

$alphabet = 'абвгдеёжзийклмнопрстуфхцчшщъыьэюяabcdefghijklmnopqrstuvwxyz0123456789';

uksort($words, function ($a, $b) use ($alphabet): int {
    $aa = preg_split('//u', mb_strtolower((string)$a, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $bb = preg_split('//u', mb_strtolower((string)$b, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $n = min(count($aa), count($bb));
    for ($i = 0; $i < $n; $i++) {
        $ia = mb_strpos($alphabet, $aa[$i], 0, 'UTF-8');
        $ib = mb_strpos($alphabet, $bb[$i], 0, 'UTF-8');
        $ia = $ia === false ? 10000 + mb_ord($aa[$i], 'UTF-8') : $ia;
        $ib = $ib === false ? 10000 + mb_ord($bb[$i], 'UTF-8') : $ib;
        if ($ia !== $ib) {
            return $ia <=> $ib;
        }
    }
    return count($aa) <=> count($bb);
});

ksort($freqChar, SORT_STRING);
ksort($freq, SORT_STRING);

function table(array $data, string $a = 'Элемент', string $b = 'Частота'): void
{
    echo '<table><thead><tr><th>' . esc($a) . '</th><th>' . esc($b) . '</th></tr></thead><tbody>';
    foreach ($data as $k => $v) {
        echo '<tr><td>' . esc((string)$k) . '</td><td>' . (int)$v . '</td></tr>';
    }
    echo '</tbody></table>';
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Результат анализа</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header>
    <h1>Результаты анализа текста</h1>
    <p>Коноплев А.П. · 251-361</p>
</header>
<main>
    <?php if (trim($text) === ''): ?>
        <p class="empty">Нет текста для анализа</p>
    <?php else: ?>
        <h2>Исходный текст</h2>
        <pre class="original"><?= esc($text) ?></pre>

        <h2>Сводка</h2>
        <table>
            <tbody>
            <tr>
                <th>Символов с пробелами и переносами</th>
                <td><?= count($all) ?></td>
            </tr>
            <tr>
                <th>Букв</th>
                <td><?= count($letters) ?></td>
            </tr>
            <tr>
                <th>Прописных букв</th>
                <td><?= $upper ?></td>
            </tr>
            <tr>
                <th>Строчных букв</th>
                <td><?= $lower ?></td>
            </tr>
            <tr>
                <th>Знаков препинания</th>
                <td><?= $punct ?></td>
            </tr>
            <tr>
                <th>Цифр</th>
                <td><?= $digits ?></td>
            </tr>
            <tr>
                <th>Слов</th>
                <td><?= count($matches[0]) ?></td>
            </tr>
            <tr>
                <th>Обычных пробелов</th>
                <td><?= $spaces ?></td>
            </tr>
            </tbody>
        </table>

        <h2>Частоты символов без учёта регистра</h2>
        <?php table($freq, 'Символ', 'Количество'); ?>

        <h2>Частоты всех символов</h2>
        <?php table($freqChar, 'Символ', 'Количество'); ?>

        <h2>Слова по алфавиту</h2>
        <?php table($words, 'Слово', 'Количество'); ?>
    <?php endif; ?>

    <p><a href="index.html">Другой анализ</a></p>
    <p class="note">Правило: слово — последовательность Unicode-букв или цифр; внутренние дефисы сохраняются. Частоты букв объединяют регистры. HTML в исходном тексте отображается как текст.</p>
</main>
<footer>ЛР10 · Анализ текста</footer>
</body>
</html>
