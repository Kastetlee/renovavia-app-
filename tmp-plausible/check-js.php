<?php
$html = file_get_contents('http://127.0.0.1:8000/register');
preg_match_all('/src="([^"]*\.js[^"]*)"/', $html, $m);
echo "JS files:\n";
foreach ($m[1] as $js) echo "  $js\n";
echo "\nTotal HTML length: " . strlen($html) . "\n";
