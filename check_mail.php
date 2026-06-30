<?php
echo "sendmail_path: " . (ini_get('sendmail_path') ?: 'not set') . "\n";
echo "SMTP: " . (ini_get('SMTP') ?: 'not set') . "\n";
echo "smtp_port: " . ini_get('smtp_port') . "\n";
