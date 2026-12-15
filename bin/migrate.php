<?php

/** Aplica database/migrations/*.sql en orden, registrando cada una (idempotente). */

require dirname(__DIR__) . '/bootstrap.php';
Env::load();

$db = Database::getInstance()->getConnection();
$db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
    filename VARCHAR(200) PRIMARY KEY,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)');

$files = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
sort($files);
$applied = $db->query('SELECT filename FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        echo "skip  {$name}\n";
        continue;
    }
    $db->beginTransaction();
    try {
        $db->exec((string) file_get_contents($file));
        $stmt = $db->prepare('INSERT INTO schema_migrations (filename) VALUES (:f)');
        $stmt->execute(['f' => $name]);
        $db->commit();
        echo "apply {$name}\n";
    } catch (Throwable $e) {
        $db->rollBack();
        fwrite(STDERR, "FALLO {$name}: " . $e->getMessage() . "\n");
        exit(1);
    }
}
echo "Migraciones al día.\n";
