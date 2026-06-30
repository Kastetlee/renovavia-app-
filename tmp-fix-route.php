<?php
$d = new PDO("mysql:host=localhost;dbname=cx905860_renovavia;charset=utf8mb4","cx905860_renovavia","SFMVa193");
$d->exec("UPDATE users SET current_level=3, route='B_motor' WHERE id=1");
$s = $d->query("SELECT id,name,route,current_level,day_number FROM users WHERE id=1");
while($r=$s->fetch(PDO::FETCH_ASSOC)){echo implode(" | ",$r)."\n";}
