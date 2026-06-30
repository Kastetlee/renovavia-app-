<?php
// Load secrets from .env
$envFile = __DIR__ . '/.env';
if (!file_exists($envFile)) {
    echo "ERROR: .env not found\n";
    exit(1);
}
$envVars = [];
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    if (strpos(trim($line), '#') === 0) continue;
    if (strpos($line, '=') === false) continue;
    list($key, $val) = explode('=', $line, 2);
    $key = trim($key);
    $val = trim($val, " \t\r\n'\"");
    if ($val !== '') $envVars[$key] = $val;
}

$patterns = [];
foreach ($envVars as $key => $val) {
    if (in_array($key, ['DB_HOST', 'DB_NAME', 'DB_USER', 'YOOKASSA_SHOP_ID', 'TBANK_API_URL'])) continue;
    $patterns['/' . preg_quote($val, '/') . '/mi'] = "$key leak";
}

$skipDirs = ['vendor', 'node_modules', '.git'];
$skipFiles = ['secret-scanner.php', '.env'];
$extensions = ['md','html','js','json','txt','csv','php','py','sh','yml','yaml','conf','cfg','ini'];
$dir = dirname(__FILE__);
$found = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
foreach ($it as $file) {
    $ext = strtolower($file->getExtension());
    if (!in_array($ext, $extensions)) continue;
    $path = $file->getPathname();
    $skip = false;
    foreach ($skipDirs as $sd) { if (strpos($path, DIRECTORY_SEPARATOR . $sd . DIRECTORY_SEPARATOR) !== false) $skip = true; }
    foreach ($skipFiles as $sf) { if (strpos($path, $sf) !== false) $skip = true; }
    if ($skip) continue;
    $content = file_get_contents($path);
    $relPath = str_replace($dir . DIRECTORY_SEPARATOR, '', $path);
    foreach ($patterns as $pattern => $label) {
        if (preg_match($pattern, $content)) {
            preg_match_all($pattern, $content, $m);
            $found[] = "$relPath: $label (" . count($m[0]) . " match)";
        }
    }
}

if (empty($found)) {
    echo "OK: no real secrets found\n";
    exit(0);
} else {
    echo "FOUND " . count($found) . " leaks:\n";
    foreach ($found as $f) echo "  - $f\n";
    exit(1);
}
