<?php
function loadEnv($filepath) {
    if (!file_exists($filepath)) return;
    foreach (file($filepath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] ??= trim($value, " \t\n\r\0\x0B\"'");
    }
}
?>