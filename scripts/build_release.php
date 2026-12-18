<?php
/**
 * Empacotador de release para produção (P0-06).
 * Exclui artefatos de desenvolvimento, segredos, logs, cache, backups, pacotes dev e instalador.
 * Preserva proteções .htaccess em uploads/ e storage/, recria diretórios graváveis vazios
 * e ajusta RewriteBase no ZIP final (--base-path=/ por padrão) sem alterar o .htaccess local.
 *
 * Uso:
 *   php scripts/build_release.php [--version=1.1.0] [--base-path=/] [--output=storage/releases/evokb-1.1.0.zip] [--sign-key=/path/private.pem]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root = realpath(__DIR__ . '/..');
if ($root === false) {
    fwrite(STDERR, "Não foi possível resolver ROOT_PATH.\n");
    exit(1);
}

$opts = getopt('', ['version::', 'output::', 'sign-key::', 'download-url::', 'base-path::']);
$version = $opts['version'] ?? date('Y.m.d');
$basePath = trim((string) ($opts['base-path'] ?? '/'));
$basePath = '/' . trim($basePath, '/');
if ($basePath !== '/') {
    $basePath .= '/';
}

$outDir = $root . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'releases';
if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}
$outputZip = $opts['output'] ?? ($outDir . DIRECTORY_SEPARATOR . "evokb-{$version}.zip");
if (!str_starts_with($outputZip, $root) && !preg_match('#^([A-Za-z]:[\\\\/]|/)#', $outputZip)) {
    $outputZip = $root . DIRECTORY_SEPARATOR . $outputZip;
}

$excludedPrefixes = [
    '.agent/',
    '.claude/',
    '.git/',
    '.github/',
    'docker/',
    'docs/',
    'install/',
    'node_modules/',
    'releases/',
    'skills-unificadas/',
    'storage/archive/',
    'storage/backups/',
    'storage/cache/',
    'storage/private_uploads/',
    'storage/releases/',
    'storage/temp/',
    'tests/',
    'logs/',
    'uploads/',
    // Pacotes de desenvolvimento do Composer (caso composer install --no-dev não tenha sido rodado)
    'vendor/bin/',
    'vendor/myclabs/',
    'vendor/nikic/',
    'vendor/phar-io/',
    'vendor/phpstan/',
    'vendor/phpunit/',
    'vendor/sebastian/',
    'vendor/staabm/',
    'vendor/theseer/',
];

$preservedFiles = [
    'uploads/.htaccess',
    'storage/.htaccess',
];

$excludedExact = [
    '.env',
    '.dockerignore',
    'Dockerfile',
    'AGENTS.md',
    'GEMINI.md',
    'MAIN.md',
    'PLANO-CORRECOES-AUDITORIA.md',
    'PLANO-IMPLEMENTACAO-PENDENTE.md',
    'RELATORIO-IMPLEMENTACAO.md',
    'config/config.local.php',
    'install.lock',
    'phpunit.xml',
    'phpstan.neon',
];

$excludedExtensions = ['zip', 'bak', 'old', 'orig', 'log'];

if (!class_exists('ZipArchive')) {
    fwrite(STDERR, "Extensão ZipArchive não instalada.\n");
    exit(1);
}

$zip = new ZipArchive();
if ($zip->open($outputZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Não foi possível criar ZIP: {$outputZip}\n");
    exit(1);
}

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::LEAVES_ONLY
);

$added = 0;
foreach ($iterator as $file) {
    /** @var SplFileInfo $file */
    if (!$file->isFile() || $file->isLink()) {
        continue;
    }
    $full = $file->getPathname();
    $rel = str_replace('\\', '/', substr($full, strlen($root) + 1));

    $isPreserved = in_array($rel, $preservedFiles, true);

    if (!$isPreserved) {
        if (in_array($rel, $excludedExact, true)) {
            continue;
        }
        $skip = false;
        foreach ($excludedPrefixes as $prefix) {
            if (str_starts_with($rel, $prefix)) {
                $skip = true;
                break;
            }
        }
        if ($skip) {
            continue;
        }
        $ext = strtolower($file->getExtension());
        if (in_array($ext, $excludedExtensions, true)) {
            continue;
        }
    }

    if ($rel === '.htaccess') {
        $htaccessContent = (string) file_get_contents($full);
        $htaccessContent = (string) preg_replace('/^[ \t]*RewriteBase[ \t]+\S+/m', 'RewriteBase ' . $basePath, $htaccessContent, 1);
        $zip->addFromString($rel, $htaccessContent);
    } else {
        $zip->addFile($full, $rel);
    }
    $added++;
}

// Garantir estrutura de diretórios graváveis no deploy limpo
$emptyDirs = [
    'logs',
    'uploads',
    'uploads/avatars',
    'storage/cache',
    'storage/private_uploads',
    'storage/backups',
    'storage/temp',
];
foreach ($emptyDirs as $dir) {
    $zip->addEmptyDir($dir);
}

$zip->close();

$checksum = 'sha256:' . hash_file('sha256', $outputZip);
echo "Release gerada: {$outputZip}\n";
echo "RewriteBase no pacote: {$basePath}\n";
echo "Arquivos incluídos: {$added}\n";
echo "Checksum: {$checksum}\n";

$manifest = [
    'version' => $version,
    'download_url' => $opts['download-url'] ?? '',
    'checksum' => $checksum,
    'changelog' => "Release {$version}",
    'released_at' => gmdate('c'),
];

if (!empty($opts['sign-key'])) {
    $privKey = @file_get_contents($opts['sign-key']);
    if ($privKey === false) {
        fwrite(STDERR, "Chave privada não encontrada: {$opts['sign-key']}\n");
        exit(1);
    }
    $payload = implode('|', [
        $manifest['version'],
        $manifest['download_url'],
        $manifest['checksum'],
        $manifest['changelog'],
        $manifest['released_at'],
    ]);
    $signature = '';
    if (!openssl_sign($payload, $signature, $privKey, OPENSSL_ALGO_SHA256)) {
        fwrite(STDERR, "Falha ao assinar manifesto com OpenSSL.\n");
        exit(1);
    }
    $manifest['signature'] = base64_encode($signature);
}

$manifestPath = preg_replace('/\.zip$/i', '.manifest.json', $outputZip);
file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
echo "Manifesto gerado: {$manifestPath}\n";
