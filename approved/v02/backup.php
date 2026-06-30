<?php
/**
 * RenovaVia — автоматический бекап для CRON.
 * Рекомендуемый CRON: 0 3 * * * /usr/bin/php /var/www/renovavia/backup.php >> /var/log/renovavia-backup.log 2>&1
 *
 * Создаёт сжатый архив сайта, проверяет свободное место,
 * считает SHA-256, ротирует копии (daily/weekly/monthly).
 */

$cfg = [
    'source'      => '/var/www/renovavia',
    'backup_dir'  => '/var/backups/renovavia',
    'log_file'    => '/var/log/renovavia-backup.log',
    'exclude'     => ['node_modules', '.git', '.well-known', 'tmp', 'logs', '*.tar.gz', '*.log'],
    'min_free_mb' => 500,
    'keep_daily'  => 7,
    'keep_weekly' => 4,
    'keep_monthly'=> 12,
];

// CLI only
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

function logLine(string $msg): void {
    global $cfg;
    $line = date('Y-m-d H:i:s') . ' ' . $msg . PHP_EOL;
    file_put_contents($cfg['log_file'], $line, FILE_APPEND | LOCK_EX);
    echo $line;
}

function fail(string $msg): void {
    logLine('ERROR: ' . $msg);
    exit(1);
}

function ensureDir(string $dir): void {
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0750, true)) fail("Cannot create directory $dir");
    }
}

function freeSpaceMb(string $path): float {
    $bytes = @disk_free_space($path);
    return $bytes === false ? 0 : $bytes / 1024 / 1024;
}

function buildExcludeArgs(array $exclude): string {
    $args = '';
    foreach ($exclude as $pattern) {
        $args .= ' --exclude=' . escapeshellarg($pattern);
    }
    return $args;
}

function rotate(string $dir, int $daily, int $weekly, int $monthly): void {
    $files = glob($dir . '/renovavia-*.tar.gz');
    if (!$files) return;
    usort($files, function($a, $b) { return filemtime($a) <=> filemtime($b); });

    $dailyFiles = [];
    $weeklyFiles = [];
    $monthlyFiles = [];

    foreach ($files as $f) {
        $m = filemtime($f);
        $dailyFiles[] = $f;
        if (date('N', $m) === '1') $weeklyFiles[] = $f;
        if (date('j', $m) === '1') $monthlyFiles[] = $f;
    }

    $keep = [];
    foreach (array_slice(array_reverse($dailyFiles), 0, $daily) as $f) $keep[$f] = true;
    foreach (array_slice(array_reverse($weeklyFiles), 0, $weekly) as $f) $keep[$f] = true;
    foreach (array_slice(array_reverse($monthlyFiles), 0, $monthly) as $f) $keep[$f] = true;

    foreach ($files as $f) {
        if (isset($keep[$f])) continue;
        if (unlink($f)) logLine("Rotated old backup: $f");
    }
}

ensureDir($cfg['backup_dir']);

if (freeSpaceMb($cfg['backup_dir']) < $cfg['min_free_mb']) {
    fail('Insufficient disk space for backup');
}

if (!is_dir($cfg['source'])) {
    fail('Source directory not found: ' . $cfg['source']);
}

$date = date('Y-m-d_H-i-s');
$archive = $cfg['backup_dir'] . '/renovavia-' . $date . '.tar.gz';
$checksum = $archive . '.sha256';

$sourceParent = dirname($cfg['source']);
$sourceName = basename($cfg['source']);

$cmd = 'tar -czf ' . escapeshellarg($archive) . buildExcludeArgs($cfg['exclude']) . ' -C ' . escapeshellarg($sourceParent) . ' ' . escapeshellarg($sourceName);

logLine('Starting backup: ' . $archive);
exec($cmd, $out, $rc);

if ($rc !== 0) {
    fail('tar failed with code ' . $rc . ': ' . implode("\n", $out));
}

$size = filesize($archive);
$hash = hash_file('sha256', $archive);
file_put_contents($checksum, $hash . '  ' . basename($archive) . PHP_EOL);

rotate($cfg['backup_dir'], $cfg['keep_daily'], $cfg['keep_weekly'], $cfg['keep_monthly']);

logLine('Backup OK: ' . $size . ' bytes, SHA-256 ' . substr($hash, 0, 16) . '...');
exit(0);
