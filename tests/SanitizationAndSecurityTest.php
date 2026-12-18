<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

final class SanitizationAndSecurityTest extends TestCase
{
    public function testSanitizeHtmlNeutralizesXssPayloads(): void
    {
        $dirty = '<p>Olá <strong>Mundo</strong></p>'
            . '<script>alert(1)</script>'
            . '<img src="x" onerror="alert(2)">'
            . '<a href="javascript:alert(3)" target="_blank">Click</a>'
            . '<svg onload="alert(4)"></svg>'
            . '<p style="background:url(javascript:alert(5))">Texto</p>';

        $clean = sanitizeHtml($dirty);

        $this->assertStringContainsString('Olá', $clean);
        $this->assertStringContainsString('<strong>Mundo</strong>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onerror', strtolower($clean));
        $this->assertStringNotContainsString('javascript:', strtolower($clean));
        $this->assertStringNotContainsString('<svg', strtolower($clean));
        $this->assertStringNotContainsString('onload', strtolower($clean));
        $this->assertStringNotContainsString('style=', strtolower($clean));
    }

    public function testSanitizeHtmlEnforcesNoopenerOnBlankTarget(): void
    {
        $html = '<a href="https://example.com" target="_blank">Docs</a>';
        $clean = sanitizeHtml($html);
        $this->assertStringContainsString('https://example.com', $clean);
        $this->assertStringContainsString('noopener', $clean);
        $this->assertStringContainsString('noreferrer', $clean);
    }

    public function testSanitizeAiAnswerStripsDangerousTagsAndAttributes(): void
    {
        $dirty = '<p onclick="alert(1)">Resposta</p><script>evil()</script><a href="javascript:x">link</a><ul><li>Item</li></ul>';
        $clean = sanitizeAiAnswer($dirty);

        $this->assertStringContainsString('<p>Resposta</p>', $clean);
        $this->assertStringContainsString('<li>Item</li>', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('<a', $clean);
    }

    public function testIsSafeHrefBlocksUnsafeSchemes(): void
    {
        $this->assertTrue(isSafeHref('https://example.com/artigo'));
        $this->assertTrue(isSafeHref('/article/teste'));
        $this->assertTrue(isSafeHref('#secao'));
        $this->assertTrue(isSafeHref('mailto:suporte@example.com'));

        $this->assertFalse(isSafeHref('javascript:alert(1)'));
        $this->assertFalse(isSafeHref('data:text/html,<script>alert(1)</script>'));
        $this->assertFalse(isSafeHref('vbscript:msgbox(1)'));
        $this->assertFalse(isSafeHref(''));
    }

    public function testLanguageCodeValidationBlocksPathTraversal(): void
    {
        $this->assertTrue(validarCodigoIdioma('pt'));
        $this->assertTrue(validarCodigoIdioma('en-us'));
        $this->assertTrue(validarCodigoIdioma('es_ar'));

        $this->assertFalse(validarCodigoIdioma('../../uploads/x'));
        $this->assertFalse(validarCodigoIdioma('../config/db'));
        $this->assertFalse(validarCodigoIdioma('a'));
        $this->assertFalse(validarCodigoIdioma('pt.php'));
        $this->assertFalse(validarCodigoIdioma("pt\0"));
    }

    public function testCaminhoArquivoIdiomaThrowsOnTraversal(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        caminhoArquivoIdioma('../../uploads/shell');
    }

    public function testCaminhoArquivoIdiomaResolvesInsideLangDirectory(): void
    {
        $dest = caminhoArquivoIdioma('pt');
        $langRoot = realpath(ROOT_PATH . 'lang') . DIRECTORY_SEPARATOR;
        $this->assertStringStartsWith($langRoot, $dest);
        $this->assertStringEndsWith(DIRECTORY_SEPARATOR . 'pt.php', $dest);
    }

    public function testStrongPasswordValidationAndCsrfGeneration(): void
    {
        $this->assertNotTrue(validarSenhaForte('abc'));
        $this->assertNotTrue(validarSenhaForte('abcdefgh'));
        $this->assertNotTrue(validarSenhaForte('Abcdefgh'));
        $this->assertNotTrue(validarSenhaForte('Abcdefg1'));
        $this->assertTrue(validarSenhaForte('Abcdef1!'));

        $_SESSION = [];
        $token = gerarCsrfToken();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->assertSame($token, gerarCsrfToken());
    }

    public function testHexToRgbTriplet(): void
    {
        $this->assertSame('37 99 235', hexToRgbTriplet('#2563eb'));
        $this->assertSame('221 23 3', hexToRgbTriplet('#dd1703'));
        $this->assertSame('255 255 255', hexToRgbTriplet('#fff'));
        $this->assertSame('37 99 235', hexToRgbTriplet('invalid'));
    }
}
