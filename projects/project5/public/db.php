<?php
mysqli_report(MYSQLI_REPORT_OFF);

$dbHost = getenv('DB_HOST');
$dbUser = getenv('DB_USER');
$dbPassword = getenv('DB_PASSWORD');
$dbName = getenv('DB_NAME');

if ($dbHost === false || $dbUser === false || $dbPassword === false || $dbName === false) {
    http_response_code(500);
    die('Не заданы переменные окружения для подключения к базе данных.');
}

$mysql = new mysqli($dbHost, $dbUser, $dbPassword, $dbName);
if ($mysql->connect_error) {
    die('Ошибка подключения к БД: ' . $mysql->connect_error);
}
$mysql->set_charset('utf8mb4');
?>
