<?php
chdir('/var/www/renovavia');
require_once '/var/www/renovavia/lib.php';
rvSessionStart();
$_SESSION['uid'] = 1;
$_GET['action'] = 'status';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
include '/var/www/renovavia/consent-api.php';
