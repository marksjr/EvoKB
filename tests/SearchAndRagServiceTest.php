<?php

declare(strict_types=1);

namespace Tests;

use App\Services\RAGService;
use App\Services\SearchService;
use PHPUnit\Framework\TestCase;

final class SearchAndRagServiceTest extends TestCase
{
    public function testSearchServiceFulltextThresholdAndBooleanQuery(): void
    {
        $this->assertFalse(SearchService::shouldUseFulltext('js'));
        $this->assertFalse(SearchService::shouldUseFulltext('api kb'));
        $this->assertTrue(SearchService::shouldUseFulltext('configurar smtp'));

        $boolean = SearchService::buildBooleanQuery('configurar +smtp -erro (teste)');
        $this->assertSame('+configurar* +smtp* +erro* +teste*', $boolean);
    }

    public function testRagChunkHtmlPreservesHeadingsAnchorsAndOverlap(): void
    {
        $para1 = implode(' ', array_fill(0, 140, 'autenticacao'));
        $para2 = implode(' ', array_fill(0, 140, 'seguranca'));
        $html = "<h2>Configuração SMTP</h2><p>{$para1}</p><h3>Fallback Local</h3><p>{$para2}</p>";

        $chunks = RAGService::chunkHtml($html, 100, 20);
        $this->assertGreaterThanOrEqual(4, count($chunks));
        $this->assertSame('Configuração SMTP', $chunks[0]['heading']);
        $this->assertSame('configuração-smtp', $chunks[0]['heading_anchor']);
        $this->assertGreaterThan(0, $chunks[0]['token_estimate']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $chunks[0]['content_hash']);

        $headings = array_unique(array_column($chunks, 'heading'));
        $this->assertContains('Fallback Local', $headings);
    }

    public function testRagCosineSimilarityAndLexicalRanking(): void
    {
        $this->assertEqualsWithDelta(1.0, RAGService::cosineSimilarity([1, 0, 1], [1, 0, 1]), 0.0001);
        $this->assertEqualsWithDelta(0.0, RAGService::cosineSimilarity([1, 0, 0], [0, 1, 0]), 0.0001);

        $high = RAGService::lexicalScore('configurar smtp porta 587', 'Para configurar SMTP use a porta 587 com STARTTLS', 'Configuração SMTP');
        $low = RAGService::lexicalScore('configurar smtp porta 587', 'Receita de bolo de chocolate com calda', 'Culinária');
        $this->assertGreaterThan($low, $high);
    }

    public function testRagBuildCitationUrlAndCostEstimation(): void
    {
        $withAnchor = RAGService::buildCitationUrl('guia-smtp', 'porta-587', 'Texto qualquer');
        $this->assertSame('/article/guia-smtp#porta-587', $withAnchor);

        $withFragment = RAGService::buildCitationUrl('guia-smtp', '', 'Primeiro trecho do artigo para citar');
        $this->assertStringContainsString('#:~:text=', $withFragment);

        $cost = RAGService::estimateCostUsd('gemini', 1000, 500);
        $this->assertGreaterThan(0.0, $cost);
        $this->assertSame(0.0, RAGService::estimateCostUsd('ollama', 1000, 500));
    }
}
