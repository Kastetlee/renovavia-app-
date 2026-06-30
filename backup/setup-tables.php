<?php
require_once __DIR__ . '/lib.php';

$ok = true;
$messages = [];

try {
    db()->exec("CREATE TABLE IF NOT EXISTS user_milestones (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id INT UNSIGNED NOT NULL,
      milestone_num TINYINT UNSIGNED NOT NULL,
      stage_num TINYINT UNSIGNED NOT NULL,
      level_num TINYINT UNSIGNED NOT NULL,
      title VARCHAR(100) NOT NULL,
      description VARCHAR(200) NOT NULL DEFAULT '',
      icon VARCHAR(10) NOT NULL DEFAULT '\u{2B50}',
      unlocked_at DATETIME DEFAULT NULL,
      is_unlocked TINYINT(1) NOT NULL DEFAULT 0,
      INDEX idx_user (user_id),
      UNIQUE KEY uk_user_milestone (user_id, milestone_num)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = 'OK: user_milestones';
} catch (Exception $e) {
    $ok = false;
    $messages[] = 'ERROR user_milestones: ' . $e->getMessage();
}

try {
    db()->exec("CREATE TABLE IF NOT EXISTS daily_stats (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id INT UNSIGNED NOT NULL,
      log_date DATE NOT NULL,
      calories INT UNSIGNED DEFAULT 0,
      carbs_g DECIMAL(7,1) DEFAULT 0,
      fats_g DECIMAL(7,1) DEFAULT 0,
      proteins_g DECIMAL(7,1) DEFAULT 0,
      weight_kg DECIMAL(5,1) DEFAULT NULL,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uk_user_date (user_id, log_date),
      INDEX idx_user_date (user_id, log_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = 'OK: daily_stats';
} catch (Exception $e) {
    $ok = false;
    $messages[] = 'ERROR daily_stats: ' . $e->getMessage();
}

try {
    db()->exec("CREATE TABLE IF NOT EXISTS patient_analyses (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id INT UNSIGNED NOT NULL,
      analysis_type VARCHAR(50) NOT NULL DEFAULT 'other',
      analysis_name VARCHAR(200) NOT NULL DEFAULT '',
      result_text TEXT,
      analysis_date DATE NOT NULL,
      next_date DATE DEFAULT NULL,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_user (user_id),
      INDEX idx_user_date (user_id, analysis_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = 'OK: patient_analyses';
} catch (Exception $e) {
    $ok = false;
    $messages[] = 'ERROR patient_analyses: ' . $e->getMessage();
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Setup</title>
<style>body{font-family:sans-serif;padding:40px;background:#f5f5f5}
.card{max-width:500px;margin:0 auto;padding:20px;border-radius:12px;background:#fff;box-shadow:0 2px 12px rgba(0,0,0,.08)}
h2{text-align:center}
.msg{padding:10px 14px;border-radius:8px;margin:8px 0}
.msg.ok{background:#e6f7e6;color:#166b16}
.msg.err{background:#fde8e8;color:#b91c1c}
.btn{display:block;width:100%;padding:12px;border:none;border-radius:8px;background:#1b998b;color:#fff;font-size:1rem;cursor:pointer;text-align:center;text-decoration:none;margin-top:16px}
.btn:hover{background:#168d7d}
</style></head>
<body>
<div class="card">
<h2>Миграция БД</h2>
<?php foreach ($messages as $m): ?>
<div class="msg <?=strpos($m,'OK')===0?'ok':'err'?>"><?=htmlspecialchars($m)?></div>
<?php endforeach; ?>
<p style="text-align:center;color:#666;font-size:.85rem"><?=$ok?'✅ Все таблицы созданы':'❌ Были ошибки'?></p>
<a href="setup-tables.php" class="btn" onclick="return confirm('Перезапустить?')">Запустить снова</a>
</div>
</body></html>
