<?php
header('Content-Type: application/json');
require_once '../config/db.php';
require_once '../includes/functions.php';

// 0. Rate Limiting
$clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (!checkRateLimit($clientIp, 60, 60)) {
    http_response_code(429);
    echo json_encode(['error' => 'Too Many Requests. Please try again later.']);
    exit;
}

// 1. Security Check: API Key (header case-insensitive)
$headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
$headersLower = array_change_key_case($headers, CASE_LOWER);
$apiKey = $headersLower['x-api-key'] ?? ($_SERVER['HTTP_X_API_KEY'] ?? '');
$secret = getConfig('api_secret');
$rawInput = file_get_contents('php://input');
if (strlen((string) $rawInput) > 2 * 1024 * 1024) {
    http_response_code(413);
    echo json_encode(['error' => 'Payload too large (max 2MB).']);
    exit;
}
$input = json_decode((string) $rawInput, true, 10);
if ($rawInput !== '' && json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON payload or maximum nesting depth exceeded.']);
    exit;
}

function logApiRequest($pdo, $status, $message, $externalId = null, $payload = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $pdo->prepare("INSERT INTO api_integration_logs (external_id, status, message, payload, ip_address) VALUES (:eid, :st, :msg, :p, :ip)");
    $stmt->execute([':eid' => $externalId, ':st' => $status, ':msg' => $message, ':p' => $payload, ':ip' => $ip]);
}

$knownDefaultSecrets = ['5871b186d5f2aa2266191528c59134a3'];
if (empty($secret) || in_array((string) $secret, $knownDefaultSecrets, true) || !is_string($apiKey) || !hash_equals((string) $secret, $apiKey)) {
    logApiRequest($pdo, 'error', 'Unauthorized: Invalid or missing API Key', null, null);
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized. Invalid or missing API Key.']);
    exit;
}

// Rate limit adicional por chave de API (além do limite por IP)
if (!checkRateLimit('ext_key_' . hash('sha256', $apiKey), 300, 60)) {
    http_response_code(429);
    echo json_encode(['error' => 'Too Many Requests. Please try again later.']);
    exit;
}

/**
 * Processa os dados de um único funcionário no banco.
 * Se merge = false (padrão): apaga dados antigos e insere só os novos.
 * Se merge = true: apenas adiciona/atualiza sem apagar dados antigos.
 */
function processEmployee($pdo, $external_id, $data, $merge = false) {
    // Padrão: substituir tudo — apaga chaves antigas que não vieram
    if (!$merge) {
        $stmt = $pdo->prepare("DELETE FROM external_data WHERE external_id = :eid");
        $stmt->execute([':eid' => $external_id]);
    }

    $stmtUpsert = $pdo->prepare("INSERT INTO external_data (external_id, data_key, data_value)
                           VALUES (:eid, :k, :v)
                           ON DUPLICATE KEY UPDATE data_value = :v2");
    foreach ($data as $key => $value) {
        $valStr = is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE);
        $stmtUpsert->execute([':eid' => $external_id, ':k' => (string) $key, ':v' => $valStr, ':v2' => $valStr]);
    }
    return true;
}

/**
 * Valida um item (external_id + data).
 * Retorna string de erro ou null se válido.
 */
function validateItem($item, $index = null) {
    $prefix = $index !== null ? "Item #$index: " : '';

    if (!is_array($item) || !isset($item['external_id']) || !is_string($item['external_id']) || !isset($item['data']) || !is_array($item['data'])) {
        return $prefix . '"external_id" (string) and "data" (object) are required.';
    }

    $eid = trim($item['external_id']);
    if ($eid === '') {
        return $prefix . 'external_id cannot be empty.';
    }
    if (strlen($eid) > 50) {
        return $prefix . 'external_id must be 50 characters or less.';
    }
    if (count($item['data']) > 100) {
        return $prefix . 'data object cannot exceed 100 keys.';
    }
    foreach ($item['data'] as $k => $v) {
        if (!is_string($k) || trim($k) === '' || strlen($k) > 50) {
            return $prefix . 'each data key must be a non-empty string up to 50 chars.';
        }
        $encoded = is_string($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE);
        if ($encoded === false || strlen($encoded) > 10240) {
            return $prefix . "value for key '$k' exceeds maximum size of 10KB.";
        }
    }

    return null;
}

// 2. Detectar modo: lote (batch) ou único (external_id + data)
if (!is_array($input)) {
    logApiRequest($pdo, 'error', 'Invalid input structure', null, null);
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON object.']);
    exit;
}
if (array_key_exists('merge', $input) && !is_bool($input['merge'])) {
    logApiRequest($pdo, 'error', 'Invalid merge parameter (must be boolean)', null, null);
    http_response_code(400);
    echo json_encode(['error' => '"merge" must be a boolean.']);
    exit;
}
$isBatch = isset($input['batch']) && is_array($input['batch']);
$merge = (bool) ($input['merge'] ?? false);

// =============================================
// MODO LOTE (batch) — até 500 itens por vez
// =============================================
if ($isBatch) {
    $batch = $input['batch'];
    $count = count($batch);

    if ($count === 0) {
        logApiRequest($pdo, 'error', 'Batch is empty', null, null);
        http_response_code(400);
        echo json_encode(['error' => 'Batch array cannot be empty.']);
        exit;
    }

    if ($count > 500) {
        logApiRequest($pdo, 'error', "Batch too large: $count items (max 500)", null, null);
        http_response_code(400);
        echo json_encode(['error' => "Batch too large: $count items. Maximum is 500 per request."]);
        exit;
    }

    // Validar todos os itens antes de processar
    $errors = [];
    foreach ($batch as $i => $item) {
        $err = validateItem($item, $i + 1);
        if ($err !== null) {
            $errors[] = $err;
        }
    }

    if (!empty($errors)) {
        logApiRequest($pdo, 'error', 'Batch validation failed: ' . count($errors) . ' errors', null, null);
        http_response_code(400);
        echo json_encode(['error' => 'Validation failed.', 'details' => $errors]);
        exit;
    }

    // Processar todos em uma única transação
    try {
        $pdo->beginTransaction();

        $processed = 0;
        foreach ($batch as $item) {
            $eid = trim($item['external_id']);
            processEmployee($pdo, $eid, $item['data'], $merge);
            $processed++;
        }

        $pdo->commit();

        $mode = $merge ? 'merge' : 'replace';
        logApiRequest($pdo, 'success', "Batch processed ($mode): $processed items", null, null);
        echo json_encode([
            'success' => true,
            'message' => "Batch processed successfully.",
            'processed' => $processed,
            'mode' => $mode
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('External API batch DB error: ' . $e->getMessage());
        logApiRequest($pdo, 'error', 'Batch database error', null, null);
        http_response_code(500);
        echo json_encode(['error' => 'Erro interno do servidor. Nenhum item do lote foi salvo.']);
    }

    exit;
}

// =============================================
// MODO ÚNICO — 1 funcionário por requisição
// =============================================
$err = validateItem($input);
if ($err !== null) {
    logApiRequest($pdo, 'error', 'Invalid input', null, null);
    http_response_code(400);
    echo json_encode(['error' => $err]);
    exit;
}

$external_id = trim($input['external_id']);

try {
    $pdo->beginTransaction();
    processEmployee($pdo, $external_id, $input['data'], $merge);
    $pdo->commit();

    $mode = $merge ? 'merge' : 'replace';
    logApiRequest($pdo, 'success', "Data updated ($mode)", $external_id, null);
    echo json_encode(['success' => true, 'message' => 'Data updated successfully for external_id: ' . $external_id, 'mode' => $mode]);

} catch (Exception $e) {
    $pdo->rollBack();
    logApiRequest($pdo, 'error', 'Database error', $external_id, null);
    http_response_code(500);
    echo json_encode(['error' => 'Erro interno do servidor. Contate o administrador.']);
}
