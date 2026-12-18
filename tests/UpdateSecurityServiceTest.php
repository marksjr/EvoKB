<?php

declare(strict_types=1);

namespace Tests;

use App\Services\UpdateSecurityService;
use PHPUnit\Framework\TestCase;

final class UpdateSecurityServiceTest extends TestCase
{
    private UpdateSecurityService $service;
    private string $sandboxRoot;

    protected function setUp(): void
    {
        $this->service = new UpdateSecurityService();
        $this->sandboxRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'evokb_test_' . bin2hex(random_bytes(6));
        mkdir($this->sandboxRoot, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->sandboxRoot);
    }

    public function testSafeTargetPathAllowsNormalRelativeFiles(): void
    {
        $target = $this->service->safeTargetPath('src/Controllers/HomeController.php', $this->sandboxRoot);
        $this->assertNotNull($target);
        $this->assertStringStartsWith(realpath($this->sandboxRoot) . DIRECTORY_SEPARATOR, $target);
    }

    public function testSafeTargetPathRejectsZipSlipTraversal(): void
    {
        $this->assertNull($this->service->safeTargetPath('../evil.php', $this->sandboxRoot));
        $this->assertNull($this->service->safeTargetPath('src/../../pwn.php', $this->sandboxRoot));
        $this->assertNull($this->service->safeTargetPath('/etc/passwd', $this->sandboxRoot));
        $this->assertNull($this->service->safeTargetPath('C:\\Windows\\evil.php', $this->sandboxRoot));
        $this->assertNull($this->service->safeTargetPath("index.php\0.txt", $this->sandboxRoot));
    }

    public function testValidateZipEntriesRejectsZipSlipArchive(): void
    {
        $zipPath = $this->sandboxRoot . DIRECTORY_SEPARATOR . 'malicious.zip';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($zipPath, \ZipArchive::CREATE) === true);
        $zip->addFromString('../../pwn.php', '<?php echo 1;');
        $zip->close();

        $zip2 = new \ZipArchive();
        $this->assertTrue($zip2->open($zipPath) === true);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Zip Slip|inválido/i');
        try {
            $this->service->validateZipEntries($zip2, '', $this->sandboxRoot);
        } finally {
            $zip2->close();
        }
    }

    public function testValidateZipEntriesRejectsSymlink(): void
    {
        $zipPath = $this->sandboxRoot . DIRECTORY_SEPARATOR . 'symlink.zip';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($zipPath, \ZipArchive::CREATE) === true);
        $zip->addFromString('link.php', '/etc/passwd');
        // Marca entrada como symlink POSIX (0120777 << 16)
        $zip->setExternalAttributesName('link.php', \ZipArchive::OPSYS_UNIX, 0120777 << 16);
        $zip->close();

        $zip2 = new \ZipArchive();
        $this->assertTrue($zip2->open($zipPath) === true);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/simbólico/i');
        try {
            $this->service->validateZipEntries($zip2, '', $this->sandboxRoot);
        } finally {
            $zip2->close();
        }
    }

    public function testVerifyManifestSignatureFailsClosedWithoutPublicKey(): void
    {
        $manifest = [
            'version' => '1.2.0',
            'download_url' => 'https://updates.example.com/v1.2.0.zip',
            'checksum' => 'sha256:abcd',
            'changelog' => 'fixes',
            'released_at' => '2026-12-17T00:00:00Z',
            'signature' => base64_encode('fake'),
        ];

        $this->assertFalse($this->service->verifyManifestSignature($manifest, ''));
    }

    public function testVerifyManifestSignatureWithValidAndTamperedRsaKeypair(): void
    {
        $opensslCfg = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        $keyPair = @openssl_pkey_new($opensslCfg);
        $tempCnf = null;
        if ($keyPair === false) {
            // Windows CLI sem OPENSSL_CONF configurado: cria openssl.cnf mínimo temporário para o teste
            $tempCnf = $this->sandboxRoot . DIRECTORY_SEPARATOR . 'openssl.cnf';
            file_put_contents($tempCnf, "[req]\ndistinguished_name = dn\n[dn]\n");
            $opensslCfg['config'] = $tempCnf;
            $keyPair = @openssl_pkey_new($opensslCfg);
        }
        $this->assertNotFalse($keyPair, 'Falha ao gerar par de chaves RSA no OpenSSL.');

        $privateKey = '';
        $exportOk = openssl_pkey_export($keyPair, $privateKey, null, $tempCnf ? ['config' => $tempCnf] : []);
        $this->assertTrue($exportOk);
        $details = openssl_pkey_get_details($keyPair);
        $publicKey = $details['key'];

        $manifest = [
            'version' => '1.2.0',
            'download_url' => 'https://updates.example.com/v1.2.0.zip',
            'checksum' => 'sha256:0123456789abcdef',
            'changelog' => 'Security release',
            'released_at' => '2026-12-17T12:00:00Z',
        ];
        $payload = $this->service->buildManifestPayload($manifest);
        $sig = '';
        $this->assertTrue(openssl_sign($payload, $sig, $privateKey, OPENSSL_ALGO_SHA256));
        $manifest['signature'] = base64_encode($sig);

        $this->assertTrue($this->service->verifyManifestSignature($manifest, $publicKey));

        // Alterar URL invalida assinatura
        $tampered = $manifest;
        $tampered['download_url'] = 'https://evil.example.com/v1.2.0.zip';
        $this->assertFalse($this->service->verifyManifestSignature($tampered, $publicKey));
    }

    public function testIsSafeRemoteUrlEnforcesHttpsInProduction(): void
    {
        $this->assertTrue($this->service->isSafeRemoteUrl('https://updates.example.com/manifest.json', true));
        $this->assertFalse($this->service->isSafeRemoteUrl('http://updates.example.com/manifest.json', true));
        $this->assertFalse($this->service->isSafeRemoteUrl('http://localhost/manifest.json', true));
        $this->assertTrue($this->service->isSafeRemoteUrl('http://localhost/manifest.json', false));
        $this->assertFalse($this->service->isSafeRemoteUrl('file:///etc/passwd', false));
    }

    public function testPruneOldBackupsRetainsMostRecentOnly(): void
    {
        $backupDir = $this->sandboxRoot . DIRECTORY_SEPARATOR . 'backups';
        mkdir($backupDir, 0755, true);
        for ($i = 1; $i <= 7; $i++) {
            $d = $backupDir . DIRECTORY_SEPARATOR . 'b_' . $i;
            mkdir($d, 0755, true);
            file_put_contents($d . DIRECTORY_SEPARATOR . 'a.txt', 'v' . $i);
            touch($d, time() - (100 * (8 - $i)));
        }

        $removed = $this->service->pruneOldBackups($backupDir, 3);
        $this->assertSame(4, $removed);
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) return;
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') continue;
            $p = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($p) ? $this->removeDir($p) : @unlink($p);
        }
        @rmdir($dir);
    }
}
