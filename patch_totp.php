<?php
// Patch file to add generateBackupCodes function to monitoring-api.php
$file = '/var/www/renovavia/monitoring-api.php';
$content = file_get_contents($file);
$search = "function monTotpSetup(): void {";
$replace = "function generateBackupCodes(int \$count = 8, int \$len = 8): array {
    \$codes = [];
    for (\$i = 0; \$i < \$count; \$i++) {
        \$codes[] = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'), 0, \$len);
    }
    return \$codes;
}

function monTotpSetup(): void {";
$content = str_replace($search, $replace, $content);
file_put_contents($file, $content);
echo "Done";
