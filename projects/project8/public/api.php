<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(string $source, array $data): never
{
    echo json_encode(['source' => $source, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

$action = $_GET['action'] ?? 'facts';
$query = $_GET['q'] ?? '';
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$size = filter_var($_GET['per-page'] ?? 10, FILTER_VALIDATE_INT);

if (!in_array($action, ['facts', 'autocomplete'], true)
    || !is_string($query) || strlen($query) > 400 || !preg_match('//u', $query)
    || $page < 1 || $page > 1000000 || !in_array($size, [5, 10, 15, 20, 25, 50, 100], true)) {
    http_response_code(400);
    respond('error', ['message' => 'Проверьте параметры запроса']);
}

$params = $action === 'facts' ? ['page' => $page, 'per-page' => $size] : [];
if ($query !== '') {
    $params['q'] = $query;
}

if (($_GET['demo'] ?? '') !== '1') {
    $url = 'http://cat-facts-api.std-900.ist.mospolytech.ru/' . $action . '?' . http_build_query($params);
    $context = stream_context_create(['http' => ['timeout' => 3, 'follow_location' => 0,
        'header' => "Accept: application/json\r\nConnection: close"]]);
    $raw = @file_get_contents($url, false, $context, 0, 2000000);
    $data = json_decode($raw ?: 'null', true);
    if ($action === 'autocomplete' && is_array($data) && array_is_list($data)) {
        respond('api', array_slice($data, 0, 10));
    }
    $info = $data['_pagination'] ?? null;
    if ($action === 'facts' && is_array($data['records'] ?? null)
        && array_is_list($data['records'])
        && isset($info['total_count'], $info['current_page'], $info['per_page'], $info['total_pages'])) {
        respond('api', $data);
    }
}

$facts = [
    'Many adult cats have trouble digesting milk.',
    'Kittens drink milk from their mother during their first weeks.',
    'Cats use whiskers to sense nearby objects.',
    'Cats can rotate their ears toward a sound.',
    'Most cats sleep for many hours each day.',
    'Cats have a third eyelid that helps protect their eyes.',
    'Cats use their tails for balance.',
    'Cats can see in dim light better than humans.',
    'Cats have rough tongues that help them groom their fur.',
    'Domestic cats often meow to communicate with humans.',
    'Cats may purr when relaxed or stressed.',
    'Cats can move quietly on their padded paws.',
    'Cats leave scent marks when they rub their cheeks on objects.',
    'Cats usually have five toes on each front paw.',
    'Cats scratch to maintain their claws and mark territory.',
    'Cats are most active around dawn and dusk.',
];
if ($action === 'autocomplete') {
    $words = preg_split('/[^a-z]+/', strtolower(implode(' ', $facts)), -1, PREG_SPLIT_NO_EMPTY);
    $matches = array_filter(array_unique($words), fn($word) => str_starts_with($word, strtolower($query)));
    respond('demo', array_slice(array_values($matches), 0, 10));
}
$matches = array_values(array_filter($facts, fn($text) => stripos($text, $query) !== false));
$total = count($matches);
$pages = (int) ceil($total / $size);
$page = min($page, max(1, $pages));
$items = array_slice($matches, ($page - 1) * $size, $size);
respond('demo', [
    'records' => array_map(fn($text) => ['text' => $text], $items),
    '_pagination' => ['current_page' => $page, 'total_pages' => $pages,
        'total_count' => $total, 'per_page' => $size],
]);
