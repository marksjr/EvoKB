<?php
/**
 * ============================================================
 * EXEMPLO DE INTEGRAÇÃO — API de Dados Externos (Evo KB)
 * ============================================================
 *
 * Este arquivo demonstra como enviar dados de funcionários
 * para o Evo KB a partir de um sistema externo (ERP, CRM, etc.)
 *
 * MODOS DE ENVIO:
 *   1. Funcionário único  — envia dados de 1 pessoa
 *   2. Lote (batch)       — envia dados de até 500 pessoas
 *
 * COMPORTAMENTO DOS DADOS:
 *   - Padrão (replace): substitui tudo, apaga dados antigos
 *   - Com "merge": true  : só adiciona/atualiza, preserva antigos
 *
 * COMO USAR:
 *   1. Configure a URL e API_KEY abaixo
 *   2. Acesse este arquivo pelo navegador ou execute via CLI:
 *      php exemplo_envio_api.php
 *
 * ============================================================
 */

// =============================================
// CONFIGURAÇÃO — altere conforme seu ambiente
// =============================================
$CONFIG = [
    'base_url' => 'https://seudominio.com/api/external-data', // URL da API do Evo KB
    'api_key'  => 'SUBSTITUA_PELA_SUA_API_KEY',               // Chave configurada no painel admin
];

// =============================================
// FUNÇÃO DE ENVIO PARA A API
// =============================================

/**
 * Envia dados para a API do Evo KB.
 *
 * @param string $url     URL completa do endpoint
 * @param string $apiKey  Chave de autenticação
 * @param array  $payload Dados a enviar (será convertido para JSON)
 * @return array          Resposta da API decodificada
 */
function enviarParaEvoKB(string $url, string $apiKey, array $payload): array
{
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $json,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'X-API-KEY: ' . $apiKey,
        ],
    ]);

    $response   = curl_exec($ch);
    $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError  = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['erro_curl' => $curlError, 'http_code' => 0];
    }

    $decoded = json_decode($response, true) ?? ['resposta_raw' => $response];
    $decoded['http_code'] = $httpCode;

    return $decoded;
}

/**
 * Exibe o resultado formatado no terminal ou navegador.
 */
function exibirResultado(string $titulo, array $resultado): void
{
    $isCli = (php_sapi_name() === 'cli');
    $sep   = $isCli ? str_repeat('─', 60) : '';

    if ($isCli) {
        echo "\n{$sep}\n";
        echo "  {$titulo}\n";
        echo "{$sep}\n";
        echo "  HTTP Code: {$resultado['http_code']}\n";

        if (isset($resultado['success']) && $resultado['success']) {
            echo "  ✅ Sucesso: {$resultado['message']}\n";
            if (isset($resultado['processed'])) {
                echo "  📦 Processados: {$resultado['processed']}\n";
            }
            if (isset($resultado['mode'])) {
                echo "  🔄 Modo: {$resultado['mode']}\n";
            }
        } else {
            $erro = $resultado['error'] ?? $resultado['erro_curl'] ?? 'Erro desconhecido';
            echo "  ❌ Erro: {$erro}\n";
            if (isset($resultado['details'])) {
                foreach ($resultado['details'] as $d) {
                    echo "     → {$d}\n";
                }
            }
        }
    } else {
        $status  = isset($resultado['success']) && $resultado['success'] ? '✅ Sucesso' : '❌ Erro';
        $bgColor = isset($resultado['success']) && $resultado['success'] ? '#dcfce7' : '#fee2e2';
        $msg     = $resultado['message'] ?? $resultado['error'] ?? $resultado['erro_curl'] ?? 'Resposta desconhecida';

        echo "<div style='background:{$bgColor};border-radius:12px;padding:20px;margin:16px 0;font-family:system-ui;'>";
        echo "<h3 style='margin:0 0 8px;'>{$titulo}</h3>";
        echo "<p><strong>HTTP:</strong> {$resultado['http_code']} | <strong>Status:</strong> {$status}</p>";
        echo "<p><strong>Mensagem:</strong> {$msg}</p>";
        if (isset($resultado['processed'])) {
            echo "<p><strong>Processados:</strong> {$resultado['processed']} | <strong>Modo:</strong> {$resultado['mode']}</p>";
        }
        echo "<details style='margin-top:10px;'><summary style='cursor:pointer;color:#64748b;'>Ver resposta completa</summary>";
        echo "<pre style='background:#1e293b;color:#e2e8f0;padding:14px;border-radius:8px;margin-top:8px;font-size:13px;overflow-x:auto;'>";
        echo htmlspecialchars(json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        echo "</pre></details></div>";
    }
}


// =============================================
// EXEMPLO 1: ENVIO DE UM ÚNICO FUNCIONÁRIO
// =============================================
// Cenário: a empresa calcula os resultados do dia anterior
// e envia para o Evo KB toda manhã automaticamente.

$exemploUnico = [
    'external_id' => '1234',
    'data' => [
        // ── Identificação ──
        'nome'              => 'Carlos Silva',
        'cargo'             => 'Vendedor Sênior',
        'setor'             => 'Comercial',
        'loja'              => 'Filial Centro',
        'gestor'            => 'Ana Rodrigues',

        // ── Vendas Diárias (ontem) ──
        'vendas_ontem'          => 'R$3.450,00',
        'qtd_vendas_ontem'      => '18',
        'ticket_medio_ontem'    => 'R$191,67',
        'maior_venda_ontem'     => 'R$890,00',
        'clientes_ontem'        => '22',
        'taxa_conversao_ontem'  => '81.8%',

        // ── Vendas Semanais ──
        'vendas_semana'         => 'R$18.720,00',
        'qtd_vendas_semana'     => '89',
        'ticket_medio_semana'   => 'R$210,34',
        'media_diaria_semana'   => 'R$2.674,29',

        // ── Vendas Mensais ──
        'vendas_mes'            => 'R$52.340,00',
        'qtd_vendas_mes'        => '267',
        'ticket_medio_mes'      => 'R$196,03',
        'dias_trabalhados'      => '19',
        'media_diaria_mes'      => 'R$2.754,74',

        // ── Meta e Atingimento ──
        'meta_mes'              => 'R$60.000,00',
        'atingimento_meta'      => '87.2%',
        'falta_para_meta'       => 'R$7.660,00',
        'dias_restantes'        => '8',
        'necessario_por_dia'    => 'R$957,50',

        // ── Comissão ──
        'percentual_comissao'   => '4.5%',
        'comissao_acumulada'    => 'R$2.355,30',
        'comissao_projetada'    => 'R$2.700,00',
        'bonus_meta'            => 'R$500,00',

        // ── Desempenho ──
        'ranking_equipe'        => '2º de 12',
        'desempenho_geral'      => '87.2%',
        'satisfacao_cliente'    => '94.3%',
        'taxa_devolucao'        => '2.1%',
        'nps_pessoal'           => '72',

        // ── Comparativos ──
        'variacao_vs_ontem'     => '+12.4%',
        'variacao_vs_semana'    => '+8.7%',
        'variacao_vs_mes_ant'   => '+15.2%',

        // ── Atualização ──
        'periodo_referencia'    => date('d/m/Y', strtotime('-1 day')),
        'atualizado_em'         => date('d/m/Y H:i'),
    ]
];


// =============================================
// EXEMPLO 2: ENVIO EM LOTE (5 FUNCIONÁRIOS)
// =============================================
// Cenário: toda manhã o sistema da empresa envia os
// resultados de toda a equipe comercial de uma vez.

$exemploLote = [
    'batch' => [
        // ── Funcionário 1: Top performer ──
        [
            'external_id' => 'EMP-001',
            'data' => [
                'nome'                => 'Carlos Silva',
                'cargo'               => 'Vendedor Sênior',
                'setor'               => 'Comercial',
                'loja'                => 'Filial Centro',
                'gestor'              => 'Ana Rodrigues',
                'vendas_ontem'        => 'R$3.450,00',
                'qtd_vendas_ontem'    => '18',
                'ticket_medio_ontem'  => 'R$191,67',
                'clientes_ontem'      => '22',
                'taxa_conversao_ontem'=> '81.8%',
                'vendas_semana'       => 'R$18.720,00',
                'qtd_vendas_semana'   => '89',
                'vendas_mes'          => 'R$52.340,00',
                'qtd_vendas_mes'      => '267',
                'meta_mes'            => 'R$60.000,00',
                'atingimento_meta'    => '87.2%',
                'falta_para_meta'     => 'R$7.660,00',
                'percentual_comissao' => '4.5%',
                'comissao_acumulada'  => 'R$2.355,30',
                'ranking_equipe'      => '2º de 12',
                'desempenho_geral'    => '87.2%',
                'satisfacao_cliente'  => '94.3%',
                'taxa_devolucao'      => '2.1%',
                'variacao_vs_ontem'   => '+12.4%',
                'variacao_vs_mes_ant' => '+15.2%',
                'periodo_referencia'  => date('d/m/Y', strtotime('-1 day')),
                'atualizado_em'       => date('d/m/Y H:i'),
            ]
        ],

        // ── Funcionário 2: Batendo a meta ──
        [
            'external_id' => 'EMP-002',
            'data' => [
                'nome'                => 'Marina Oliveira',
                'cargo'               => 'Vendedora Pleno',
                'setor'               => 'Comercial',
                'loja'                => 'Filial Shopping',
                'gestor'              => 'Ana Rodrigues',
                'vendas_ontem'        => 'R$4.120,00',
                'qtd_vendas_ontem'    => '15',
                'ticket_medio_ontem'  => 'R$274,67',
                'clientes_ontem'      => '19',
                'taxa_conversao_ontem'=> '78.9%',
                'vendas_semana'       => 'R$22.350,00',
                'qtd_vendas_semana'   => '76',
                'vendas_mes'          => 'R$61.800,00',
                'qtd_vendas_mes'      => '298',
                'meta_mes'            => 'R$55.000,00',
                'atingimento_meta'    => '112.4%',
                'falta_para_meta'     => 'Meta atingida!',
                'percentual_comissao' => '5.0%',
                'comissao_acumulada'  => 'R$3.090,00',
                'ranking_equipe'      => '1º de 12',
                'desempenho_geral'    => '112.4%',
                'satisfacao_cliente'  => '97.1%',
                'taxa_devolucao'      => '0.8%',
                'variacao_vs_ontem'   => '+5.6%',
                'variacao_vs_mes_ant' => '+22.3%',
                'periodo_referencia'  => date('d/m/Y', strtotime('-1 day')),
                'atualizado_em'       => date('d/m/Y H:i'),
            ]
        ],

        // ── Funcionário 3: Em desenvolvimento ──
        [
            'external_id' => 'EMP-003',
            'data' => [
                'nome'                => 'João Mendes',
                'cargo'               => 'Vendedor Júnior',
                'setor'               => 'Comercial',
                'loja'                => 'Filial Centro',
                'gestor'              => 'Ana Rodrigues',
                'vendas_ontem'        => 'R$1.280,00',
                'qtd_vendas_ontem'    => '7',
                'ticket_medio_ontem'  => 'R$182,86',
                'clientes_ontem'      => '14',
                'taxa_conversao_ontem'=> '50.0%',
                'vendas_semana'       => 'R$7.450,00',
                'qtd_vendas_semana'   => '38',
                'vendas_mes'          => 'R$28.900,00',
                'qtd_vendas_mes'      => '142',
                'meta_mes'            => 'R$40.000,00',
                'atingimento_meta'    => '72.3%',
                'falta_para_meta'     => 'R$11.100,00',
                'percentual_comissao' => '3.0%',
                'comissao_acumulada'  => 'R$867,00',
                'ranking_equipe'      => '8º de 12',
                'desempenho_geral'    => '72.3%',
                'satisfacao_cliente'  => '88.5%',
                'taxa_devolucao'      => '4.2%',
                'variacao_vs_ontem'   => '-3.1%',
                'variacao_vs_mes_ant' => '+8.9%',
                'periodo_referencia'  => date('d/m/Y', strtotime('-1 day')),
                'atualizado_em'       => date('d/m/Y H:i'),
            ]
        ],

        // ── Funcionário 4: Área diferente (Suporte) ──
        [
            'external_id' => 'EMP-004',
            'data' => [
                'nome'                  => 'Fernanda Costa',
                'cargo'                 => 'Analista de Suporte',
                'setor'                 => 'Suporte ao Cliente',
                'loja'                  => 'Matriz',
                'gestor'                => 'Ricardo Lima',
                'chamados_ontem'        => '34',
                'chamados_resolvidos'   => '31',
                'taxa_resolucao_ontem'  => '91.2%',
                'tempo_medio_resposta'  => '12 min',
                'chamados_semana'       => '156',
                'taxa_resolucao_semana' => '93.6%',
                'chamados_mes'          => '612',
                'taxa_resolucao_mes'    => '94.1%',
                'meta_resolucao'        => '90.0%',
                'atingimento_meta'      => '104.6%',
                'satisfacao_cliente'    => '96.2%',
                'nps_pessoal'           => '78',
                'ranking_equipe'        => '1º de 6',
                'desempenho_geral'      => '96.2%',
                'chamados_pendentes'    => '3',
                'variacao_vs_ontem'     => '+2.1%',
                'variacao_vs_mes_ant'   => '+5.4%',
                'periodo_referencia'    => date('d/m/Y', strtotime('-1 day')),
                'atualizado_em'         => date('d/m/Y H:i'),
            ]
        ],

        // ── Funcionário 5: Gestor com visão de equipe ──
        [
            'external_id' => 'EMP-005',
            'data' => [
                'nome'                    => 'Ana Rodrigues',
                'cargo'                   => 'Gerente Comercial',
                'setor'                   => 'Comercial',
                'loja'                    => 'Regional Sul',
                'gestor'                  => 'Diretoria',
                'vendas_equipe_ontem'     => 'R$15.870,00',
                'vendas_equipe_semana'    => 'R$89.340,00',
                'vendas_equipe_mes'       => 'R$312.500,00',
                'meta_equipe_mes'         => 'R$350.000,00',
                'atingimento_equipe'      => '89.3%',
                'falta_para_meta_equipe'  => 'R$37.500,00',
                'total_funcionarios'      => '12',
                'funcionarios_na_meta'    => '5',
                'funcionarios_acima_80'   => '9',
                'funcionarios_abaixo_80'  => '3',
                'melhor_vendedor'         => 'Marina Oliveira',
                'ticket_medio_equipe'     => 'R$198,40',
                'taxa_conversao_equipe'   => '74.2%',
                'satisfacao_equipe'       => '93.8%',
                'taxa_devolucao_equipe'   => '2.4%',
                'comissao_propria'        => 'R$4.687,50',
                'bonus_equipe'            => 'R$1.200,00',
                'desempenho_geral'        => '89.3%',
                'variacao_vs_ontem'       => '+6.8%',
                'variacao_vs_mes_ant'     => '+11.7%',
                'periodo_referencia'      => date('d/m/Y', strtotime('-1 day')),
                'atualizado_em'           => date('d/m/Y H:i'),
            ]
        ],
    ]
];


// =============================================
// EXECUÇÃO DOS EXEMPLOS
// =============================================

$isCli  = (php_sapi_name() === 'cli');
$url    = $CONFIG['base_url'];
$apiKey = $CONFIG['api_key'];

if (!$isCli) {
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Teste API Evo KB</title></head><body style='max-width:800px;margin:40px auto;padding:0 20px;font-family:system-ui;'>";
    echo "<h1 style='color:#1e293b;'>Teste de Integração — API Evo KB</h1>";
    echo "<p style='color:#64748b;'>Enviando dados de exemplo para <code>{$url}</code></p><hr>";
}

// ── Teste 1: Funcionário Único ──
if (!$isCli) echo "<h2>Exemplo 1: Funcionário Único</h2>";
if (!$isCli) {
    echo "<details style='margin-bottom:12px;'><summary style='cursor:pointer;color:#2563eb;font-weight:600;'>Ver JSON enviado</summary>";
    echo "<pre style='background:#1e293b;color:#e2e8f0;padding:14px;border-radius:8px;font-size:12px;overflow-x:auto;margin-top:8px;'>";
    echo htmlspecialchars(json_encode($exemploUnico, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo "</pre></details>";
}

$resultado1 = enviarParaEvoKB($url, $apiKey, $exemploUnico);
exibirResultado('Exemplo 1: Funcionário Único (Carlos Silva — EMP-001)', $resultado1);

// ── Teste 2: Lote com 5 Funcionários ──
if (!$isCli) echo "<h2 style='margin-top:32px;'>Exemplo 2: Lote com 5 Funcionários</h2>";
if (!$isCli) {
    echo "<details style='margin-bottom:12px;'><summary style='cursor:pointer;color:#2563eb;font-weight:600;'>Ver JSON enviado</summary>";
    echo "<pre style='background:#1e293b;color:#e2e8f0;padding:14px;border-radius:8px;font-size:12px;overflow-x:auto;margin-top:8px;'>";
    echo htmlspecialchars(json_encode($exemploLote, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo "</pre></details>";
}

$resultado2 = enviarParaEvoKB($url, $apiKey, $exemploLote);
exibirResultado('Exemplo 2: Lote — 5 Funcionários (Equipe Comercial + Suporte)', $resultado2);

// ── Resumo ──
if (!$isCli) {
    echo "<div style='background:#f1f5f9;border-radius:12px;padding:24px;margin-top:32px;'>";
    echo "<h3>Resumo dos Perfis Enviados</h3>";
    echo "<table style='width:100%;border-collapse:collapse;margin-top:12px;font-size:14px;'>";
    echo "<tr style='background:#e2e8f0;'><th style='padding:8px 12px;text-align:left;'>ID</th><th style='padding:8px 12px;text-align:left;'>Nome</th><th style='padding:8px 12px;text-align:left;'>Cargo</th><th style='padding:8px 12px;text-align:left;'>Setor</th><th style='padding:8px 12px;text-align:right;'>Desempenho</th></tr>";

    $perfis = [
        ['EMP-001', 'Carlos Silva',     'Vendedor Sênior',      'Comercial',         '87.2%'],
        ['EMP-002', 'Marina Oliveira',   'Vendedora Pleno',      'Comercial',         '112.4%'],
        ['EMP-003', 'João Mendes',       'Vendedor Júnior',      'Comercial',         '72.3%'],
        ['EMP-004', 'Fernanda Costa',    'Analista de Suporte',  'Suporte ao Cliente', '96.2%'],
        ['EMP-005', 'Ana Rodrigues',     'Gerente Comercial',    'Comercial',         '89.3%'],
    ];

    foreach ($perfis as $p) {
        $perf  = (float) str_replace(['%', ','], ['', '.'], $p[4]);
        $color = $perf >= 100 ? '#16a34a' : ($perf >= 80 ? '#2563eb' : '#d97706');
        echo "<tr style='border-bottom:1px solid #e2e8f0;'>";
        echo "<td style='padding:8px 12px;font-family:monospace;'>{$p[0]}</td>";
        echo "<td style='padding:8px 12px;'>{$p[1]}</td>";
        echo "<td style='padding:8px 12px;'>{$p[2]}</td>";
        echo "<td style='padding:8px 12px;'>{$p[3]}</td>";
        echo "<td style='padding:8px 12px;text-align:right;font-weight:700;color:{$color};'>{$p[4]}</td>";
        echo "</tr>";
    }

    echo "</table></div>";

    echo "<div style='margin-top:24px;padding:20px;background:#dbeafe;border-radius:12px;'>";
    echo "<p><strong>Próximos passos:</strong></p>";
    echo "<ol style='margin-top:8px;padding-left:20px;'>";
    echo "<li>Configure a <code>api_secret</code> no painel admin do Evo KB</li>";
    echo "<li>Altere a <code>\$CONFIG['api_key']</code> neste arquivo para a mesma chave</li>";
    echo "<li>Vincule os <code>external_id</code> (EMP-001, etc.) aos usuários no Evo KB</li>";
    echo "<li>Acesse o perfil do usuário → aba <strong>\"Meus Resultados\"</strong> para ver os dados</li>";
    echo "</ol></div>";

    echo "</body></html>";
} else {
    echo "\n" . str_repeat('═', 60) . "\n";
    echo "  Exemplos finalizados. Verifique os resultados acima.\n";
    echo str_repeat('═', 60) . "\n\n";
}
