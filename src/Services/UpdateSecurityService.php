<?php

namespace App\Services;

/**
 * Serviços puros e testáveis de segurança para o sistema de atualização remota/manual (P0-03).
 */
class UpdateSecurityService
{
    /** @var array<int, string> */
    private array $excludedPaths;

    /** @var array<int, string> */
    private array $allowedExtensions;

    /**
     * @param array<int, string> $excludedPaths
     * @param array<int, string> $allowedExtensions
     */
    public function __construct(
        array $excludedPaths = [],
        array $allowedExtensions = [
            'php', 'phtml', 'js', 'css', 'map', 'json', 'sql', 'txt', 'md',
            'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'woff', 'woff2', 'ttf', 'eot', 'svg', 'htaccess'
        ]
    ) {
        $this->excludedPaths = $excludedPaths ?: [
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
        $this->allowedExtensions = $allowedExtensions;
    }

    public function isExcluded(string $relativePath): bool
    {
        $normalized = ltrim(str_replace('\\', '/', $relativePath), './');
        foreach ($this->excludedPaths as $excluded) {
            if (str_starts_with($normalized, $excluded)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Valida e resolve o caminho destino dentro do rootPath (anti Zip Slip / path traversal).
     */
    public function safeTargetPath(string $relativePath, string $rootPath): ?string
    {
        $normalized = str_replace('\\', '/', $relativePath);
        if (
            $normalized === ''
            || str_starts_with($normalized, '/')
            || str_contains($normalized, "\0")
            || preg_match('/^[A-Za-z]:/', $normalized)
        ) {
            return null;
        }
        if (preg_match('#(^|/)\.\.(/|$)#', $normalized)) {
            return null;
        }

        $root = realpath($rootPath);
        if ($root === false) {
            return null;
        }

        $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        $parent = realpath(dirname($target));
        if ($parent === false) {
            $dir = dirname($target);
            while (!is_dir($dir) && dirname($dir) !== $dir) {
                $dir = dirname($dir);
            }
            $parent = realpath($dir);
        }
        if ($parent === false) {
            return null;
        }

        $rootPrefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $parentPrefix = rtrim($parent, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strpos($parentPrefix, $rootPrefix) !== 0) {
            return null;
        }

        return $target;
    }

    /**
     * Valida se uma URL de atualização é HTTPS segura (HTTP apenas para localhost fora de produção).
     */
    public function isSafeRemoteUrl(string $url, bool $isProduction = true): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return false;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '') {
            return false;
        }
        if ($scheme === 'https') {
            return true;
        }
        if (!$isProduction && $scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }
        return false;
    }

    /**
     * Monta o payload canônico assinado no manifesto.
     *
     * @param array<string, mixed> $manifest
     */
    public function buildManifestPayload(array $manifest): string
    {
        return implode('|', [
            (string) ($manifest['version'] ?? ''),
            (string) ($manifest['download_url'] ?? ''),
            (string) ($manifest['checksum'] ?? ''),
            (string) ($manifest['changelog'] ?? ''),
            (string) ($manifest['released_at'] ?? ''),
        ]);
    }

    /**
     * Verifica assinatura RSA/SHA-256 do manifesto.
     * Fail-closed: sem chave pública configurada, SEMPRE retorna false.
     *
     * @param array<string, mixed> $manifest
     */
    public function verifyManifestSignature(array $manifest, string $publicKey): bool
    {
        $publicKey = trim($publicKey);
        if ($publicKey === '') {
            return false;
        }
        if (empty($manifest['version']) || empty($manifest['download_url']) || empty($manifest['signature'])) {
            return false;
        }
        $signature = base64_decode((string) $manifest['signature'], true);
        if ($signature === false) {
            return false;
        }
        $payload = $this->buildManifestPayload($manifest);
        $key = @openssl_pkey_get_public($publicKey);
        if ($key === false) {
            return false;
        }
        return openssl_verify($payload, $signature, $key, OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * Valida todas as entradas de um arquivo ZIP: rejeita traversal, symlinks e extensões não permitidas.
     */
    public function validateZipEntries(\ZipArchive $zip, string $prefix, string $rootPath): void
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if ($entryName === false) {
                throw new \RuntimeException('Entrada inválida no pacote ZIP.');
            }

            // Rejeitar symlinks POSIX (0120000) em qualquer entrada do ZIP
            $opsys = 0;
            $attr = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attr)) {
                $posixMode = ($attr >> 16) & 0170000;
                if ($opsys === \ZipArchive::OPSYS_UNIX && $posixMode === 0120000) {
                    throw new \RuntimeException('Pacote de atualização contém link simbólico não permitido.');
                }
            }

            $relativePath = ($prefix !== '' && str_starts_with($entryName, $prefix))
                ? substr($entryName, strlen($prefix))
                : $entryName;

            if ($relativePath === '' || str_ends_with($relativePath, '/')) {
                continue;
            }
            if ($this->isExcluded($relativePath) || $relativePath === 'manifest.json') {
                continue;
            }
            if ($this->safeTargetPath($relativePath, $rootPath) === null) {
                throw new \RuntimeException('Pacote de atualização contém caminho inválido (Zip Slip).');
            }

            $basename = basename($relativePath);
            $ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
            if ($basename !== '.htaccess' && ($ext === '' || !in_array($ext, $this->allowedExtensions, true))) {
                throw new \RuntimeException('Pacote de atualização contém extensão de arquivo não permitida: ' . $basename);
            }
        }
    }

    /**
     * Remove backups antigos mantendo apenas os $maxKeep mais recentes.
     */
    public function pruneOldBackups(string $backupDir, int $maxKeep = 5): int
    {
        if (!is_dir($backupDir)) {
            return 0;
        }
        $entries = [];
        foreach (scandir($backupDir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $full = rtrim($backupDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $item;
            if (is_dir($full)) {
                $entries[$full] = filemtime($full) ?: 0;
            }
        }
        arsort($entries);
        $removed = 0;
        $idx = 0;
        foreach (array_keys($entries) as $dir) {
            $idx++;
            if ($idx <= $maxKeep) {
                continue;
            }
            $this->removeDirectoryRecursive($dir);
            $removed++;
        }
        return $removed;
    }

    private function removeDirectoryRecursive(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path) && !is_link($path)) {
                $this->removeDirectoryRecursive($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
