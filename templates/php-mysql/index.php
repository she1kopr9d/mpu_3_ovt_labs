<?php
header('Content-Type: text/plain; charset=utf-8');
$db = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), getenv('DB_NAME'));
echo 'PHP подключился к MySQL';
