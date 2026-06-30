<?php
$d = new PDO("mysql:host=localhost;dbname=cx905860_renovavia;charset=utf8mb4","cx905860_renovavia","SFMVa193");
$s = $d->query("SELECT * FROM consents WHERE user_id = 1 ORDER BY granted_at DESC");
while($r=$s->fetch(PDO::FETCH_ASSOC)){echo implode(" | ",$r)."\n";}
if(!$s->rowCount()) echo "NO ROWS\n";
