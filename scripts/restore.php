<?php
/**
 * Script CLI de restauração de backup gerado por scripts/backup.php (P2-06).
 * Exige flag explícita --confirm para evitar sobrescrita acidental.
 *
 * Uso:
 *   php scripts/restore.php --file=/backups/evokb/backup_20261217_030000.zip --confirm
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/config.php';

$opts = getopt('', ['file:', 'confirm']);
$zipFile = $opts['file'] ?? '';
$confirmed = array_key_exists('confirm', $opts);

if ($zipFile === '' || !is_file($zipFile)) {
    fwrite(STDERR, "Informe um arquivo de backup válido via --file=<caminho.zip>\n");
    exit(1);
}
if (!$confirmed) {
    fwrite(STDERR, "Operação destrutiva bloqueada. Passe --confirm para restaurar banco e uploads.\n");
    exit(1);
}

// Verificar checksum .sha256 se existir
$shaFile = $zipFile . '.sha256';
if (is_file($shaFile)) {
    $expected = strtolower(trim(explode(' ', trim((string) file_get_contents($shaFile)))[0]));
    $actual = hash_file('sha256', $zipFile);
    if (!hash_equals($expected, $actual)) {
        fwrite(STDERR, "Checksum SHA-256 inválido! Restauração abortada.\n");
        exit(1);
    }
}

$zip = new ZipArchive();
if ($zip->open($zipFile) !== true) {
    fwrite(STDERR, "Não foi possível abrir o ZIP de backup.\n");
    exit(1);
}

$security = new \App\Services\UpdateSecurityService([]);
$sqlContent = $zip->getFromName('database.sql');
if ($sqlContent === false) {
    $zip->close();
    fwrite(STDERR, "Backup inválido: database.sql ausente.\n");
    exit(1);
}

// 1. Restaurar uploads (validando anti Zip Slip antes de gravar)
$restoredFiles = 0;
for ($i = 0; $i < $zip->numFiles; $i++) {
    $entry = $zip->getNameIndex($i);
    if ($entry === false || $entry === 'database.sql' || str_ends_with($entry, '/')) {
        continue;
    }
    if (!str_starts_with($entry, 'uploads/') && !str_starts_with($entry, 'storage/private_uploads/')) {
        continue;
    }
    $target = $security->safeTargetPath($entry, ROOT_PATH);
    if ($target === null) {
        $zip->close();
        fwrite(STDERR, "Entrada inválida detectada no ZIP: {$entry}\n");
        exit(1);
    }
    $dir = dirname($target);
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    $data = $zip->getFromIndex($i);
    if ($data !== false) {
        file_put_contents($target, $data);
        $restoredFiles++;
    }
}
$zip->close();

// 2. Restaurar banco de dados
$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec($sqlContent);

echo "Restauração concluída: banco restaurado + {$restoredFiles} arquivo(s) de upload restaurado(s).\n";
