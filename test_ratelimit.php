<?php
require "/var/www/renovavia/lib.php";
$result = rateLimit('test_ratelimit', 3, 60);
echo $result ? "PASS\n" : "BLOCKED\n";
$result2 = rateLimit('test_ratelimit', 3, 60);
echo $result2 ? "PASS\n" : "BLOCKED\n";
$result3 = rateLimit('test_ratelimit', 3, 60);
echo $result3 ? "PASS\n" : "BLOCKED\n";
$result4 = rateLimit('test_ratelimit', 3, 60);
echo $result4 ? "PASS\n" : "BLOCKED\n";
