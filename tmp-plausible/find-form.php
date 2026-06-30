<?php
$html = file_get_contents('http://127.0.0.1:8000/register');
preg_match_all('/action="([^"]+)"/', $html, $m);
echo "Form actions:\n";
print_r($m[1]);
preg_match_all('/<form[^>]*>/', $html, $f);
echo "Forms:\n";
print_r($f[0]);
