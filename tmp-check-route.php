<?php
$d = new PDO("mysql:host=localhost;dbname=cx905860_renovavia;charset=utf8mb4","cx905860_renovavia","SFMVa193");
$s = $d->query("SELECT id,name,email,route,current_level,day_number FROM users WHERE active=1 LIMIT 10");
while($r=$s->fetch(PDO::FETCH_ASSOC)){echo implode(" | ",$r)."\n";}
