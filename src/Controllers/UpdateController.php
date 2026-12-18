<?php

namespace App\Controllers;

use Core\Controller;
use App\Models\UpdateModel;
use App\Services\UpdateSecurityService;

class UpdateController extends Controller
{
    private $model;
    private UpdateSecurityService $security;
    private $backupDir;
    private $tempDir;
    private $excludedPaths = [
        'config/config.php',
        'config/config.local.php',
        'config/db.php',
        '.env',
        'uploads/',
        'storage/',
        'install/',
        'releases/',
        'docs/',
        'logs/',
        '.agent/',
        '.claude/',
        'skills-unificadas/',
    ];

    public function __construct()
    {
        $this->model = new UpdateModel();
        $this->security = new UpdateSecurityService($this->excludedPaths);
        $this->backupDir = ROOT_PATH . 'storage' . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR;
        $this->tempDir = ROOT_PATH . 'storage' . DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR;
    }

    public function index()
    {
        $data = [
            'title' => __('updates_title'),
            'currentVersion' => $this->model->getCurrentVersion(),
            'manifestUrl' => $this->model->getManifestUrl(),
            'history' => $this->model->getUpdateHistory(),
        ];
        $this->render('admin/updates/index', $data);
    }

    public function check()
    {
        $manifestUrl = $this->model->getManifestUrl();
        if (empty($manifestUrl)) {
            $this->json(['success' => false, 'error' => __('updates_no_manifest_url')]);
        }

        $current = $this->model->getCurrentVersion();

        $this->assertSafeRemoteUrl($manifestUrl);
        $response = $this->downloadUrl($manifestUrl, 15);

        if ($response === false) {
            $this->json(['success' => false, 'error' => __('updates_connection_error')]);
        }

        $manifest = json_decode($response, true);
        if (!$manifest || !isset($manifest['version'])) {
            $this->json(['success' => false, 'error' => __('updates_invalid_manifest')]);
        }
        if (!$this->verifyManifestSignature($manifest)) {
            $this->json(['success' => false, 'error' => __('updates_invalid_manifest')]);
        }

        $available = version_compare($manifest['version'], $current, '>');

        $this->json([
            'success' => true,
            'available' => $available,
            'current' => $current,
            'latest' => $manifest['version'],
            'changelog' => $manifest['changelog'] ?? '',
            'released_at' => $manifest['released_at'] ?? '',
            'download_url' => $manifest['download_url'] ?? '',
        ]);
    }

    public function apply()
    {
        set_time_limit(300);

        $csrfToken = (string) ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $csrfToken)) {
            $this->json(['success' => false, 'error' => 'CSRF token inválido.'], 403);
        }

        // Lock para prevenir updates simultâneos
        $lockFile = $this->tempDir . '.update.lock';
        if (file_exists($lockFile) && (time() - filemtime($lockFile)) < 300) {
            $this->json(['success' => false, 'error' => __('updates_already_running')]);
        }

        if (!class_exists('ZipArchive')) {
            $this->json(['success' => false, 'error' => __('updates_no_zip')]);
        }

        // Verificar permissão de escrita
        if (!is_writable(ROOT_PATH)) {
            $this->json(['success' => false, 'error' => __('updates_no_write_permission')]);
        }

        // Buscar manifest
        $manifestUrl = $this->model->getManifestUrl();
        $this->assertSafeRemoteUrl($manifestUrl);
        $manifestJson = $this->downloadUrl($manifestUrl, 15);

        $manifest = json_decode((string) $manifestJson, true);
        if (!$manifest || empty($manifest['download_url'])) {
            $this->json(['success' => false, 'error' => __('updates_invalid_manifest')]);
        }
        if (!$this->verifyManifestSignature($manifest)) {
            $this->json(['success' => false, 'error' => __('updates_invalid_manifest')]);
        }

        $currentVersion = $this->model->getCurrentVersion();
        $newVersion = $manifest['version'];
        $changelog = $manifest['changelog'] ?? '';
        $userName = $_SESSION['usuario_nome'] ?? 'admin';

        // Criar diretórios
        $this->ensureDir($this->tempDir);
        $this->ensureDir($this->backupDir);

        // Criar lock
        file_put_contents($lockFile, time());

        try {
            // 1. Download do ZIP
            $zipPath = $this->tempDir . 'update_' . $newVersion . '.zip';
            $downloaded = $this->downloadFile($manifest['download_url'], $zipPath);
            if (!$downloaded) {
                throw new \Exception(__('updates_download_failed'));
            }

            // 2. Verificar checksum se fornecido (restrito a sha256)
            if (!empty($manifest['checksum'])) {
                $parts = explode(':', $manifest['checksum'], 2);
                if (count($parts) === 2 && strtolower($parts[0]) === 'sha256') {
                    $expected = strtolower($parts[1]);
                    $actual = hash_file('sha256', $zipPath);
                    if (!hash_equals($expected, $actual)) {
                        throw new \Exception(__('updates_checksum_failed'));
                    }
                } else {
                    throw new \Exception(__('updates_checksum_failed'));
                }
            }

            // 3. Abrir ZIP e listar arquivos
            $zip = new \ZipArchive();
            if ($zip->open($zipPath) !== true) {
                throw new \Exception(__('updates_zip_corrupt'));
            }

            // Detectar prefixo do ZIP (ex: "projeto-main/")
            $prefix = '';
            if ($zip->numFiles > 0) {
                $firstName = $zip->getNameIndex(0);
                if (substr($firstName, -1) === '/') {
                    $prefix = $firstName;
                }
            }

            $this->validateZipEntries($zip, $prefix);

            // 4. Backup dos arquivos que serão sobrescritos
            $backupName = date('Y-m-d_His') . '_v' . $newVersion;
            $backupPath = $this->backupDir . $backupName . DIRECTORY_SEPARATOR;
            $this->ensureDir($backupPath);

            $filesUpdated = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);

                // Remover prefixo
                $relativePath = $prefix ? substr($entryName, strlen($prefix)) : $entryName;
                if (empty($relativePath) || substr($relativePath, -1) === '/') continue;

                // Verificar exclusões
                if ($this->isExcluded($relativePath)) continue;
                $targetFile = $this->safeTargetPath($relativePath);
                if ($targetFile === null) {
                    throw new \Exception('Caminho inválido no pacote de atualização.');
                }

                // Backup do arquivo existente
                if (file_exists($targetFile)) {
                    $backupFile = $backupPath . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
                    $this->ensureDir(dirname($backupFile));
                    copy($targetFile, $backupFile);
                }

                $filesUpdated++;
            }

            // 5. Extrair arquivos
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                $relativePath = $prefix ? substr($entryName, strlen($prefix)) : $entryName;
                if (empty($relativePath) || substr($relativePath, -1) === '/') continue;
                if ($this->isExcluded($relativePath)) continue;

                $targetFile = $this->safeTargetPath($relativePath);
                if ($targetFile === null) {
                    throw new \Exception('Caminho inválido no pacote de atualização.');
                }
                $this->ensureDir(dirname($targetFile));

                $content = $zip->getFromIndex($i);
                if ($content !== false) {
                    file_put_contents($targetFile, $content);
                }
            }

            $zip->close();

            // 6. Executar migrações SQL se existirem (somente com opt-in explícito)
            $migrationsApplied = 0;
            $migrationFile = ROOT_PATH . 'migrations.sql';
            if (file_exists($migrationFile) && getConfig('update_allow_sql_migrations', '0') === '1') {
                $migrationsApplied = $this->runMigrations($migrationFile, $backupPath);
            }

            // 7. Atualizar versão no banco
            $this->model->setVersion($newVersion);

            // 8. Log
            $migrationInfo = $migrationsApplied > 0 ? ", $migrationsApplied migrações SQL executadas" : "";
            $this->model->logUpdate($currentVersion, $newVersion, 'success', $backupPath, $changelog, $userName, "$filesUpdated arquivos atualizados$migrationInfo");

            if (function_exists('registrarLog')) {
                registrarLog('UPDATE', "Sistema atualizado de v$currentVersion para v$newVersion");
            }

            // 9. Limpar temp
            @unlink($zipPath);
            @unlink($lockFile);
            @unlink($migrationFile);
            $this->security->pruneOldBackups($this->backupDir, 5);

            $this->json([
                'success' => true,
                'message' => __('updates_success'),
                'version' => $newVersion,
                'files' => $filesUpdated
            ]);

        } catch (\Exception $e) {
            @unlink($lockFile);

            $logId = $this->model->logUpdate($currentVersion, $newVersion, 'failed', '', $changelog, $userName, $e->getMessage());

            $this->json(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function upload()
    {
        set_time_limit(300);

        $csrfToken = (string) ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $csrfToken)) {
            $this->json(['success' => false, 'error' => 'CSRF token inválido.'], 403);
        }

        if (!isset($_FILES['update_zip']) || $_FILES['update_zip']['error'] !== UPLOAD_ERR_OK) {
            $this->json(['success' => false, 'error' => __('updates_upload_no_file')]);
        }

        $ext = strtolower(pathinfo($_FILES['update_zip']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'zip') {
            $this->json(['success' => false, 'error' => __('updates_upload_invalid_format')]);
        }

        // Lock para prevenir updates simultâneos
        $lockFile = $this->tempDir . '.update.lock';
        if (file_exists($lockFile) && (time() - filemtime($lockFile)) < 300) {
            $this->json(['success' => false, 'error' => __('updates_already_running')]);
        }

        if (!class_exists('ZipArchive')) {
            $this->json(['success' => false, 'error' => __('updates_no_zip')]);
        }

        if (!is_writable(ROOT_PATH)) {
            $this->json(['success' => false, 'error' => __('updates_no_write_permission')]);
        }

        $this->ensureDir($this->tempDir);
        $this->ensureDir($this->backupDir);

        $currentVersion = $this->model->getCurrentVersion();
        $userName = $_SESSION['usuario_nome'] ?? 'admin';

        // Mover ZIP para temp
        $zipPath = $this->tempDir . 'upload_' . time() . '.zip';
        move_uploaded_file($_FILES['update_zip']['tmp_name'], $zipPath);

        file_put_contents($lockFile, time());

        try {
            $zip = new \ZipArchive();
            if ($zip->open($zipPath) !== true) {
                throw new \Exception(__('updates_zip_corrupt'));
            }

            // Detectar versão do manifesto dentro do ZIP, se existir
            $newVersion = $currentVersion;
            $changelog = '';
            $prefix = '';

            if ($zip->numFiles > 0) {
                $firstName = $zip->getNameIndex(0);
                if (substr($firstName, -1) === '/') {
                    $prefix = $firstName;
                }
            }

            $this->validateZipEntries($zip, $prefix);

            // Tentar ler manifest.json de dentro do ZIP
            $manifestContent = $zip->getFromName($prefix . 'manifest.json');
            if ($manifestContent !== false) {
                $manifest = json_decode($manifestContent, true);
                if ($manifest && isset($manifest['version'])) {
                    $newVersion = $manifest['version'];
                    $changelog = $manifest['changelog'] ?? '';
                }
            }

            // Se não achou manifest, incrementar versão
            if ($newVersion === $currentVersion) {
                $parts = explode('.', $currentVersion);
                $parts[count($parts) - 1] = (int)end($parts) + 1;
                $newVersion = implode('.', $parts);
            }

            // Backup
            $backupName = date('Y-m-d_His') . '_v' . $newVersion;
            $backupPath = $this->backupDir . $backupName . DIRECTORY_SEPARATOR;
            $this->ensureDir($backupPath);

            $filesUpdated = 0;

            // Backup dos arquivos existentes
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                $relativePath = $prefix ? substr($entryName, strlen($prefix)) : $entryName;
                if (empty($relativePath) || substr($relativePath, -1) === '/') continue;
                if ($relativePath === 'manifest.json') continue;
                if ($this->isExcluded($relativePath)) continue;

                $targetFile = $this->safeTargetPath($relativePath);
                if ($targetFile === null) {
                    throw new \Exception('Caminho inválido no pacote de atualização.');
                }
                if (file_exists($targetFile)) {
                    $backupFile = $backupPath . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
                    $this->ensureDir(dirname($backupFile));
                    copy($targetFile, $backupFile);
                }
                $filesUpdated++;
            }

            // Extrair arquivos
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                $relativePath = $prefix ? substr($entryName, strlen($prefix)) : $entryName;
                if (empty($relativePath) || substr($relativePath, -1) === '/') continue;
                if ($relativePath === 'manifest.json') continue;
                if ($this->isExcluded($relativePath)) continue;

                $targetFile = $this->safeTargetPath($relativePath);
                if ($targetFile === null) {
                    throw new \Exception('Caminho inválido no pacote de atualização.');
                }
                $this->ensureDir(dirname($targetFile));

                $content = $zip->getFromIndex($i);
                if ($content !== false) {
                    file_put_contents($targetFile, $content);
                }
            }

            $zip->close();

            // Migrações SQL (somente com opt-in explícito)
            $migrationsApplied = 0;
            $migrationFile = ROOT_PATH . 'migrations.sql';
            if (file_exists($migrationFile) && getConfig('update_allow_sql_migrations', '0') === '1') {
                $migrationsApplied = $this->runMigrations($migrationFile, $backupPath);
            }

            $this->model->setVersion($newVersion);

            $migrationInfo = $migrationsApplied > 0 ? ", $migrationsApplied migrações SQL executadas" : "";
            $this->model->logUpdate($currentVersion, $newVersion, 'success', $backupPath, $changelog, $userName, "Upload manual: $filesUpdated arquivos atualizados$migrationInfo");

            if (function_exists('registrarLog')) {
                registrarLog('UPDATE', "Sistema atualizado via upload de v$currentVersion para v$newVersion");
            }

            @unlink($zipPath);
            @unlink($lockFile);
            @unlink($migrationFile);
            $this->security->pruneOldBackups($this->backupDir, 5);

            $this->json([
                'success' => true,
                'message' => __('updates_success'),
                'version' => $newVersion,
                'files' => $filesUpdated
            ]);

        } catch (\Exception $e) {
            @unlink($lockFile);
            @unlink($zipPath);

            $this->model->logUpdate($currentVersion, $newVersion ?? 'unknown', 'failed', '', '', $userName, $e->getMessage());
            $this->json(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function rollback()
    {
        $csrfToken = (string) ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $csrfToken)) {
            $this->json(['success' => false, 'error' => 'CSRF token inválido.'], 403);
        }

        $lastUpdate = $this->model->getLastSuccessfulUpdate();
        if (!$lastUpdate || empty($lastUpdate['backup_path'])) {
            $this->json(['success' => false, 'error' => __('updates_no_backup')]);
        }

        $backupPath = $lastUpdate['backup_path'];
        if (!is_dir($backupPath)) {
            $this->json(['success' => false, 'error' => __('updates_backup_not_found')]);
        }

        try {
            $filesRestored = 0;
            $this->restoreFromBackup($backupPath, ROOT_PATH, $filesRestored);

            // Reverter versão
            $this->model->setVersion($lastUpdate['version_from']);
            $this->model->updateLogStatus($lastUpdate['id'], 'rolled_back', "$filesRestored arquivos restaurados");

            if (function_exists('registrarLog')) {
                registrarLog('ROLLBACK', "Sistema revertido de v{$lastUpdate['version_to']} para v{$lastUpdate['version_from']}");
            }

            $this->json([
                'success' => true,
                'message' => __('updates_rollback_success'),
                'version' => $lastUpdate['version_from'],
                'files' => $filesRestored
            ]);

        } catch (\Exception $e) {
            $this->json(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // --- Helpers ---

    private function isExcluded($relativePath)
    {
        return $this->security->isExcluded((string) $relativePath);
    }

    private function assertSafeRemoteUrl(string $url): void
    {
        $isProduction = (getenv('APP_ENV') ?: 'production') === 'production';
        if (!$this->security->isSafeRemoteUrl($url, $isProduction)) {
            $this->json(['success' => false, 'error' => 'URL de atualização inválida (HTTPS obrigatório).'], 400);
        }
    }

    private function verifyManifestSignature(array $manifest): bool
    {
        $publicKey = trim((string) (getenv('UPDATE_MANIFEST_PUBLIC_KEY') ?: getConfig('update_manifest_public_key', '')));
        // Fail-closed (P0-03): sem chave pública configurada, rejeita atualização remota
        return $this->security->verifyManifestSignature($manifest, $publicKey);
    }

    private function downloadUrl(string $url, int $timeout = 120)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            $isProduction = (getenv('APP_ENV') ?: 'production') === 'production';
            if (defined('CURLOPT_PROTOCOLS_STR') && defined('CURLOPT_REDIR_PROTOCOLS_STR')) {
                $allowedProtos = $isProduction ? 'https' : 'https,http';
                curl_setopt($ch, CURLOPT_PROTOCOLS_STR, $allowedProtos);
                curl_setopt($ch, CURLOPT_REDIR_PROTOCOLS_STR, $allowedProtos);
            } elseif (defined('CURLPROTO_HTTPS')) {
                $protoMask = $isProduction ? CURLPROTO_HTTPS : (CURLPROTO_HTTPS | CURLPROTO_HTTP);
                curl_setopt($ch, CURLOPT_PROTOCOLS, $protoMask);
                curl_setopt($ch, CURLOPT_REDIR_PROTOCOLS, $protoMask);
            }
            if (function_exists('configurarSSLCurl')) {
                \configurarSSLCurl($ch);
            }
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($response === false || $httpCode !== 200) {
                return false;
            }
            return $response;
        }
        $ctx = stream_context_create([
            'http' => ['timeout' => $timeout, 'follow_location' => 1, 'max_redirects' => 3],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        return @file_get_contents($url, false, $ctx);
    }

    private function safeTargetPath(string $relativePath): ?string
    {
        return $this->security->safeTargetPath($relativePath, ROOT_PATH);
    }

    private function validateZipEntries(\ZipArchive $zip, string $prefix): void
    {
        $this->security->validateZipEntries($zip, $prefix, ROOT_PATH);
    }

    private function ensureDir($dir)
    {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    private function downloadFile($url, $destination)
    {
        $this->assertSafeRemoteUrl($url);
        $content = $this->downloadUrl($url, 120);
        if ($content === false) {
            @unlink($destination);
            return false;
        }
        return file_put_contents($destination, $content) !== false;
    }

    private function runMigrations($migrationFile, $backupPath)
    {
        $db = \Core\Database::getInstance();
        $sql = file_get_contents($migrationFile);

        if (empty(trim($sql))) return 0;

        // Backup do schema atual antes de migrar
        $this->backupSchema($backupPath);

        // Separar statements por ;
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            fn($s) => !empty($s) && $s !== '--'
        );

        $count = 0;
        foreach ($statements as $statement) {
            // Ignorar comentários puros
            if (str_starts_with($statement, '--') && !str_contains($statement, "\n")) continue;

            $db->exec($statement);
            $count++;
        }

        return $count;
    }

    private function backupSchema($backupPath)
    {
        $db = \Core\Database::getInstance();
        $this->ensureDir($backupPath);

        $tables = $db->query("SHOW TABLES")->fetchAll(\PDO::FETCH_COLUMN);
        $schema = "";

        foreach ($tables as $table) {
            $create = $db->query("SHOW CREATE TABLE `$table`")->fetch(\PDO::FETCH_ASSOC);
            $schema .= ($create['Create Table'] ?? '') . ";\n\n";
        }

        file_put_contents($backupPath . 'schema_backup.sql', $schema);
    }

    private function restoreFromBackup($backupDir, $targetDir, &$count)
    {
        $items = scandir($backupDir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $source = $backupDir . $item;
            $dest = $targetDir . $item;
            if (is_dir($source)) {
                $this->restoreFromBackup($source . DIRECTORY_SEPARATOR, $dest . DIRECTORY_SEPARATOR, $count);
            } else {
                $this->ensureDir(dirname($dest));
                copy($source, $dest);
                $count++;
            }
        }
    }
}
