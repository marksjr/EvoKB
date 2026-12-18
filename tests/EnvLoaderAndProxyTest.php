<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class EnvLoaderAndProxyTest extends TestCase
{
    /** @var array<string, string|false> */
    private array $savedEnv = [];

    /** @var array<string, mixed> */
    private array $savedServer = [];

    protected function setUp(): void
    {
        require_once ROOT_PATH . 'config/env.php';
        $this->savedServer = $_SERVER;
        foreach (['EVOKB_TEST_A', 'EVOKB_TEST_B', 'EVOKB_TEST_EXISTING', 'APP_HTTPS', 'TRUST_PROXY_PRIVATE_NET', 'TRUSTED_PROXIES'] as $k) {
            $this->savedEnv[$k] = getenv($k);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->savedEnv as $k => $v) {
            if ($v === false) {
                putenv($k);
                unset($_ENV[$k], $_SERVER[$k]);
            } else {
                putenv($k . '=' . $v);
                $_ENV[$k] = $v;
            }
        }
        $_SERVER = $this->savedServer;
    }

    public function testLoadEnvParsesFileWithoutOverwritingExistingSystemEnv(): void
    {
        putenv('EVOKB_TEST_EXISTING=from-easypanel');
        $_ENV['EVOKB_TEST_EXISTING'] = 'from-easypanel';
        putenv('EVOKB_TEST_A');
        unset($_ENV['EVOKB_TEST_A']);
        putenv('EVOKB_TEST_B');
        unset($_ENV['EVOKB_TEST_B']);

        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'evokb_env_' . bin2hex(random_bytes(4)) . '.env';
        file_put_contents($tmpFile, implode("\n", [
            '# Comment line',
            'EVOKB_TEST_EXISTING=from-dotenv-should-be-ignored',
            'EVOKB_TEST_A=hello_world # inline comment',
            'export EVOKB_TEST_B="line1\nline2"',
        ]));

        try {
            evokb_load_env($tmpFile, true);
            $this->assertSame('from-easypanel', getenv('EVOKB_TEST_EXISTING'));
            $this->assertSame('hello_world', getenv('EVOKB_TEST_A'));
            $this->assertSame("line1\nline2", getenv('EVOKB_TEST_B'));
        } finally {
            @unlink($tmpFile);
        }
    }

    public function testHttpsDetectionSupportsEasypanelTraefikAndBlocksPublicSpoofing(): void
    {
        putenv('APP_HTTPS=false');
        putenv('TRUST_PROXY_PRIVATE_NET=false');
        putenv('TRUSTED_PROXIES');
        unset($_SERVER['HTTPS'], $_SERVER['SERVER_PORT']);

        // Spoofed X-Forwarded-Proto from untrusted public IP must be rejected
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
        $_SERVER['REMOTE_ADDR'] = '203.0.113.50';
        $this->assertFalse(evokb_is_https_request());

        // Docker/Traefik private network IP trusted only when TRUST_PROXY_PRIVATE_NET=true
        $_SERVER['REMOTE_ADDR'] = '172.18.0.2';
        $this->assertFalse(evokb_is_https_request());

        putenv('TRUST_PROXY_PRIVATE_NET=true');
        $this->assertTrue(evokb_is_https_request());

        // Public IP still rejected even when TRUST_PROXY_PRIVATE_NET=true
        $_SERVER['REMOTE_ADDR'] = '203.0.113.50';
        $this->assertFalse(evokb_is_https_request());

        // APP_HTTPS=true always enforces HTTPS
        putenv('APP_HTTPS=true');
        $this->assertTrue(evokb_is_https_request());
    }

    public function testDockerFilesExistForEasypanelDeploy(): void
    {
        $this->assertFileExists(ROOT_PATH . 'Dockerfile');
        $this->assertFileExists(ROOT_PATH . '.dockerignore');
        $this->assertFileExists(ROOT_PATH . 'docker/entrypoint.sh');
        $this->assertFileExists(ROOT_PATH . 'docker/apache-vhost.conf');
        $this->assertFileExists(ROOT_PATH . 'docker/php-prod.ini');

        $dockerfile = (string) file_get_contents(ROOT_PATH . 'Dockerfile');
        $this->assertStringContainsString('HEALTHCHECK', $dockerfile);
        $this->assertStringContainsString('--no-dev', $dockerfile);
        $this->assertStringContainsString('RewriteBase /', $dockerfile);
    }
}
