<?php
require "/var/www/renovavia/lib.php";
$p = db();
$q = $p->query("SHOW COLUMNS FROM users LIKE 'birth_year'");
$r = $q->fetch();
echo $r ? "birth_year: EXISTS\n" : "birth_year: MISSING\n";
$q2 = $p->query("SHOW COLUMNS FROM users LIKE 'gender'");
$r2 = $q2->fetch();
echo $r2 ? "gender: EXISTS\n" : "gender: MISSING\n";
