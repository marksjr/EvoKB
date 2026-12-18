<?php
/**
 * Runner CLI de migrations versionadas (P2-06).
 *
 * Uso:
 *   php scripts/migrate.php [--status]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/db.php';

$statusOnly = in_array('--status', $argv, true);
$migrationsDir = ROOT_PATH . 'migrations';

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `schema_migrations` (
      `version` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
      `checksum` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
      `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`version`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$applied = $pdo->query("SELECT version, checksum, applied_at FROM schema_migrations ORDER BY version ASC")->fetchAll(PDO::FETCH_ASSOC);
$appliedMap = [];
foreach ($applied as $row) {
    $appliedMap[$row['version']] = $row;
}

$files = glob($migrationsDir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
sort($files);

if ($statusOnly) {
    foreach ($files as $file) {
        $ver = basename($file);
        $state = isset($appliedMap[$ver]) ? ('APPLIED ' . $appliedMap[$ver]['applied_at']) : 'PENDING';
        echo sprintf("%-50s %s\n", $ver, $state);
    }
    exit(0);
}

$ran = 0;
foreach ($files as $file) {
    $version = basename($file);
    $sql = (string) file_get_contents($file);
    $checksum = hash('sha256', $sql);

    if (isset($appliedMap[$version])) {
        if (!hash_equals($appliedMap[$version]['checksum'], $checksum)) {
            fwrite(STDERR, "AVISO: checksum alterado para migration já aplicada: {$version}\n");
        }
        continue;
    }

    echo "Aplicando migration {$version}...\n";
    try {
        $pdo->exec($sql);
        $stmt = $pdo->prepare("INSERT INTO schema_migrations (version, checksum) VALUES (:v, :c)");
        $stmt->execute([':v' => $version, ':c' => $checksum]);
        $ran++;
    } catch (Throwable $e) {
        fwrite(STDERR, "ERRO em {$version}: " . $e->getMessage() . "\n");
        exit(1);
    }
}

echo "Migrations concluídas ({$ran} aplicadas).\n";
