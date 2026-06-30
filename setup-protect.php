<?php
require_once __DIR__ . '/lib.php';

$ok = true;
$messages = [];

try {
    db()->exec("CREATE TABLE IF NOT EXISTS medications (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id INT UNSIGNED NOT NULL,
      name VARCHAR(200) NOT NULL,
      dose VARCHAR(100) NOT NULL DEFAULT '',
      frequency VARCHAR(100) NOT NULL DEFAULT '',
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_user (user_id),
      INDEX idx_user_created (user_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = 'OK: medications';
} catch (Exception $e) {
    $ok = false;
    $messages[] = 'ERROR medications: ' . $e->getMessage();
}

try {
    db()->exec("CREATE TABLE IF NOT EXISTS medication_log (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      medication_id INT UNSIGNED NOT NULL,
      user_id INT UNSIGNED NOT NULL,
      taken_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_medication (medication_id),
      INDEX idx_user_date (user_id, taken_at),
      INDEX idx_date (taken_at),
      FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = 'OK: medication_log';
} catch (Exception $e) {
    $ok = false;
    $messages[] = 'ERROR medication_log: ' . $e->getMessage();
}

try {
    db()->exec("CREATE TABLE IF NOT EXISTS health_habits (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id INT UNSIGNED NOT NULL,
      habit_key VARCHAR(50) NOT NULL,
      value VARCHAR(200) NOT NULL DEFAULT '',
      recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uk_user_habit (user_id, habit_key),
      INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = 'OK: health_habits';
} catch (Exception $e) {
    $ok = false;
    $messages[] = 'ERROR health_habits: ' . $e->getMessage();
}

try {
    db()->exec("CREATE TABLE IF NOT EXISTS health_calendar (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id INT UNSIGNED NOT NULL,
      event_date DATE NOT NULL,
      event_type VARCHAR(50) NOT NULL DEFAULT 'note',
      title VARCHAR(200) NOT NULL DEFAULT '',
      description TEXT,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_user (user_id),
      INDEX idx_user_date (user_id, event_date),
      INDEX idx_date (event_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = 'OK: health_calendar';
} catch (Exception $e) {
    $ok = false;
    $messages[] = 'ERROR health_calendar: ' . $e->getMessage();
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Setup Protect</title>
<style>body{font-family:sans-serif;padding:40px;background:#f5f5f5}
.card{max-width:500px;margin:0 auto;padding:20px;border-radius:12px;background:#fff;box-shadow:0 2px 12px rgba(0,0,0,.08)}
h2{text-align:center;color:#2e7d5e}
.msg{padding:10px 14px;border-radius:8px;margin:8px 0}
.msg.ok{background:#e6f7e6;color:#166b16}
.msg.err{background:#fde8e8;color:#b91c1c}
.btn{display:block;width:100%;padding:12px;border:none;border-radius:8px;background:#2e7d5e;color:#fff;font-size:1rem;cursor:pointer;text-align:center;text-decoration:none;margin-top:16px}
.btn:hover{background:#1e5a42}
</style></head>
<body>
<div class="card">
<h2>🛡️ Protect — миграция БД</h2>
<?php foreach ($messages as $m): ?>
<div class="msg <?=strpos($m,'OK')===0?'ok':'err'?>"><?=htmlspecialchars($m)?></div>
<?php endforeach; ?>
<p style="text-align:center;color:#666;font-size:.85rem"><?=$ok?'✅ Все таблицы созданы':'❌ Были ошибки'?></p>
<a href="setup-protect.php" class="btn" onclick="return confirm('Перезапустить?')">Запустить снова</a>
</div>
</body></html>
