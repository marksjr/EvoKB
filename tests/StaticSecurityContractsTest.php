<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Testes de contrato de segurança e conformidade arquitetural (P0/P1/P2/GEMINI.md).
 */
final class StaticSecurityContractsTest extends TestCase
{
    public function testInstallSqlHasNoHardcodedApiSecretAndNoSvgExtension(): void
    {
        $sql = (string) file_get_contents(ROOT_PATH . 'install/install.sql');
        $this->assertStringNotContainsString('5871b186d5f2aa2266191528c59134a3', $sql);
        $this->assertDoesNotMatchRegularExpression("/'allowed_extensions',\s*'[^']*\\bsvg\\b/i", $sql);
    }

    public function testNoCsrfTokenInHtmlHrefOrQueryStrings(): void
    {
        $dirs = ['views', 'admin', 'auth', 'includes'];
        $violations = [];
        foreach ($dirs as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(ROOT_PATH . $dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') continue;
                $content = (string) file_get_contents($file->getPathname());
                if (str_contains($content, 'csrf_token=')) {
                    $violations[] = $file->getPathname();
                }
            }
        }
        $this->assertSame([], $violations, 'Found csrf_token= in URL/HTML: ' . implode(', ', $violations));
    }

    public function testNoRuntimeCdnDependenciesInViews(): void
    {
        $dirs = ['views', 'includes', 'admin', 'auth', 'install'];
        $violations = [];
        foreach ($dirs as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(ROOT_PATH . $dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') continue;
                $content = (string) file_get_contents($file->getPathname());
                if (preg_match('#https://(cdn\.tailwindcss\.com|unpkg\.com|cdnjs\.cloudflare\.com|cdn\.jsdelivr\.net|code\.jquery\.com)#i', $content)) {
                    $violations[] = $file->getPathname();
                }
            }
        }
        $this->assertSame([], $violations, 'Found external CDN in: ' . implode(', ', $violations));
    }

    public function testHtaccessBlocksSensitivePathsAndLegacyPhp(): void
    {
        $htaccess = (string) file_get_contents(ROOT_PATH . '.htaccess');
        $this->assertStringContainsString('Options -Indexes', $htaccess);
        $this->assertStringContainsString('migrations|releases|scripts', $htaccess);
        $this->assertStringContainsString('RewriteRule ^(admin|auth|api)/.+\.php$ - [F,L]', $htaccess);

        $installHtaccess = (string) file_get_contents(ROOT_PATH . 'install/.htaccess');
        $this->assertStringContainsString('install.lock', $installHtaccess);
        $this->assertStringContainsString('\.(sql|', $installHtaccess);
    }

    public function testLocalCompiledAssetsAndVersionedMigrationsExist(): void
    {
        $this->assertFileExists(ROOT_PATH . 'assets/css/app.css');
        $this->assertGreaterThan(1000, filesize(ROOT_PATH . 'assets/css/app.css'));
        $this->assertFileExists(ROOT_PATH . 'assets/vendor/lucide/lucide.min.js');
        $this->assertFileExists(ROOT_PATH . 'assets/vendor/fontawesome/css/all.min.css');
        $this->assertFileExists(ROOT_PATH . 'migrations/20261217_000_schema_migrations.sql');
        $this->assertFileExists(ROOT_PATH . 'migrations/20261217_001_fulltext_search.sql');
        $this->assertFileExists(ROOT_PATH . 'migrations/20261217_002_rag_chunks_and_metrics.sql');
        $this->assertFileExists(ROOT_PATH . 'migrations/20261217_003_email_queue_and_forms_hardening.sql');
    }

    public function testConfigFailsFastInProductionWithoutCredentials(): void
    {
        $configPhp = (string) file_get_contents(ROOT_PATH . 'config/config.php');
        $this->assertStringContainsString("exit('Service Unavailable: database credentials not configured for production.')", $configPhp);
    }

    public function testDeadLegacyScriptsWereRemoved(): void
    {
        $removed = [
            'admin/posts_list.php',
            'admin/upload_image.php',
            'admin/users_list.php',
            'admin/forms_list.php',
            'admin/pages_list.php',
            'admin/update.php',
            'auth/login.php',
            'auth/logout.php',
            'auth/register.php',
            'api/search_ajax.php',
            'api/generate_form_ajax.php',
            'api/comments_ajax.php',
            'view.php',
            'page_view.php',
        ];
        foreach ($removed as $rel) {
            $this->assertFileDoesNotExist(ROOT_PATH . $rel, "Dead legacy script still exists: {$rel}");
        }
    }

    public function testActiveViewsAndPagesRespectModularityLimit(): void
    {
        $violations = [];
        foreach (['views', 'admin', 'auth'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(ROOT_PATH . $dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                $lines = count(file($file->getPathname()) ?: []);
                if ($lines > 600) {
                    $violations[] = str_replace(ROOT_PATH, '', $file->getPathname()) . " ({$lines} lines)";
                }
            }
        }
        $this->assertSame([], $violations, 'Monolithic files >600 lines: ' . implode(', ', $violations));
    }

    public function testNoFloatingCreateOrViewModalsInAdminAndAuth(): void
    {
        $violations = [];
        foreach (['views/admin', 'admin', 'auth'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(ROOT_PATH . $dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                $content = (string) file_get_contents($file->getPathname());
                if (preg_match('/fixed\s+inset-0/', $content)) {
                    $violations[] = str_replace(ROOT_PATH, '', $file->getPathname());
                }
            }
        }
        $this->assertSame([], $violations, 'Unexpected fixed inset-0 overlay found in: ' . implode(', ', $violations));
    }

    public function testEnvExampleAndErrorMonitorAreWired(): void
    {
        $this->assertFileExists(ROOT_PATH . '.env.example');
        $indexPhp = (string) file_get_contents(ROOT_PATH . 'public/index.php');
        $this->assertStringContainsString('ErrorMonitorService::register()', $indexPhp);
        $this->assertStringContainsString("GLOBALS['csp_nonce']", $indexPhp);
    }

    public function testRepositoryIsCleanAndReadyForGithubWithAutoInstall(): void
    {
        $this->assertFileExists(ROOT_PATH . '.gitignore');
        $gitignore = (string) file_get_contents(ROOT_PATH . '.gitignore');
        foreach (['.env', 'config/config.local.php', 'install.lock', '/uploads/*', '/logs/*', '/vendor/', '/node_modules/', '/.agent/', '/.claude/'] as $rule) {
            $this->assertStringContainsString($rule, $gitignore);
        }

        // Sem dados pessoais, segredos ou travas locais
        $this->assertFileDoesNotExist(ROOT_PATH . 'install.lock');
        $this->assertFileDoesNotExist(ROOT_PATH . 'config/config.local.php');
        $this->assertFileDoesNotExist(ROOT_PATH . '.env');
        $this->assertFileDoesNotExist(ROOT_PATH . 'logs/php_errors.log');

        // Uploads limpo (apenas .htaccess e .gitkeep)
        $uploadFiles = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(ROOT_PATH . 'uploads', \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && !in_array($f->getFilename(), ['.htaccess', '.gitkeep'], true)) {
                $uploadFiles[] = $f->getPathname();
            }
        }
        $this->assertSame([], $uploadFiles, 'Unexpected personal files in uploads/: ' . implode(', ', $uploadFiles));

        // Sem referências pessoais ou paths locais em install.sql e functions.php
        $installSql = (string) file_get_contents(ROOT_PATH . 'install/install.sql');
        $this->assertMatchesRegularExpression("/'smtp_from',\s*''/", $installSql);
        $this->assertStringNotContainsString('flaticon.com', $installSql);

        $functionsPhp = (string) file_get_contents(ROOT_PATH . 'includes/functions.php');
        $this->assertDoesNotMatchRegularExpression('/[A-Za-z]:[\\\\\/](wamp|xampp)/i', $functionsPhp);

        // Auto-install pronto para Easypanel/Docker e web
        $this->assertFileExists(ROOT_PATH . 'scripts/auto_install.php');
        $entrypoint = (string) file_get_contents(ROOT_PATH . 'docker/entrypoint.sh');
        $this->assertStringContainsString('scripts/auto_install.php', $entrypoint);
    }
}
