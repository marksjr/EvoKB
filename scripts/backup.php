<?php
/**
 * Backup automático de banco MySQL + uploads públicos/privados com política de retenção (P2-06).
 *
 * Uso:
 *   php scripts/backup.php [--dest=/backups/evokb] [--retain=14] [--mysqldump=/path/mysqldump]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/../config/config.php';

$opts = getopt('', ['dest::', 'retain::', 'mysqldump::']);
$destBase = $opts['dest'] ?? (ROOT_PATH . 'storage' . DIRECTORY_SEPARATOR . 'backups_full');
$retain = max(1, (int) ($opts['retain'] ?? 14));
$mysqldump = $opts['mysqldump'] ?? (getenv('MYSQLDUMP_BIN') ?: 'mysqldump');

if (!is_dir($destBase)) {
    mkdir($destBase, 0750, true);
}

$stamp = date('Ymd_His');
$workDir = rtrim($destBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'backup_' . $stamp;
mkdir($workDir, 0750, true);

// 1. Dump do banco de dados (via mysqldump ou fallback PHP PDO)
$sqlFile = $workDir . DIRECTORY_SEPARATOR . 'database.sql';
$env = $_ENV;
$env['MYSQL_PWD'] = DB_PASS;

$dumpCmd = sprintf(
    '%s --single-transaction --routines --triggers -h %s -u %s %s',
    escapeshellarg($mysqldump),
    escapeshellarg(DB_HOST),
    escapeshellarg(DB_USER),
    escapeshellarg(DB_NAME)
);

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['file', $sqlFile, 'wb'],
    2 => ['pipe', 'w'],
];
$proc = @proc_open($dumpCmd, $descriptors, $pipes, null, $env);
$dumpOk = false;
if (is_resource($proc)) {
    fclose($pipes[0]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exitCode = proc_close($proc);
    $dumpOk = ($exitCode === 0 && is_file($sqlFile) && filesize($sqlFile) > 0);
    if (!$dumpOk) {
        fwrite(STDERR, "mysqldump falhou (code={$exitCode}): {$stderr}\nUsando fallback PDO...\n");
    }
}

if (!$dumpOk) {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $fh = fopen($sqlFile, 'wb');
    fwrite($fh, "SET FOREIGN_KEY_CHECKS=0;\n");
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
        fwrite($fh, "\nDROP TABLE IF EXISTS `{$table}`;\n" . ($create['Create Table'] ?? '') . ";\n");
        $stmt = $pdo->query("SELECT * FROM `{$table}`");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $cols = array_map(static fn($c) => '`' . $c . '`', array_keys($row));
            $vals = array_map(static fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
            fwrite($fh, "INSERT INTO `{$table}` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n");
        }
    }
    fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($fh);
}

// 2. Empacotar banco + uploads + storage/private_uploads em arquivo ZIP único
$zipPath = $workDir . '.zip';
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Falha ao criar ZIP de backup: {$zipPath}\n");
    exit(1);
}
$zip->addFile($sqlFile, 'database.sql');

$uploadSources = [
    'uploads' => ROOT_PATH . 'uploads',
    'storage/private_uploads' => ROOT_PATH . 'storage' . DIRECTORY_SEPARATOR . 'private_uploads',
];
foreach ($uploadSources as $prefix => $dir) {
    if (!is_dir($dir)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $fi) {
        if ($fi->isFile()) {
            $rel = $prefix . '/' . str_replace('\\', '/', substr($fi->getPathname(), strlen($dir) + 1));
            $zip->addFile($fi->getPathname(), $rel);
        }
    }
}
$zip->close();

@unlink($sqlFile);
@rmdir($workDir);

$sha256 = hash_file('sha256', $zipPath);
file_put_contents($zipPath . '.sha256', $sha256 . '  ' . basename($zipPath) . "\n");

// 3. Política de retenção
$allZips = glob(rtrim($destBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'backup_*.zip') ?: [];
rsort($allZips);
foreach (array_slice($allZips, $retain) as $old) {
    @unlink($old);
    @unlink($old . '.sha256');
}

echo "Backup concluído: {$zipPath}\nSHA-256: {$sha256}\n";
