<?php
if (!isset($pdo)) {
    http_response_code(403);
    exit;
}

$msg = '';
$erro = '';
$sensitiveFields = [
    'api_key_gemini',
    'api_key_openai',
    'api_key_groq',
    'api_key_openrouter',
    'api_key_grok',
    'api_key_deepseek',
    'api_key_anthropic',
    'api_key_ollama',
    'smtp_pass',
    'email_api_key',
    'google_client_secret'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrfToken($_POST['csrf_token'] ?? '');

    $fields = [
        'site_name',
        'site_tagline',
        'site_logo_url',
        'footer_description',
        'logo_type',
        'logo_text',
        'logo_upload_path',
        'favicon_url',
        'primary_color',
        'date_format',
        'ai_provider',
        'api_key_gemini',
        'model_gemini',
        'api_key_openai',
        'model_openai',
        'api_key_groq',
        'model_groq',
        'api_key_openrouter',
        'model_openrouter',
        'api_key_grok',
        'model_grok',
        'api_key_deepseek',
        'model_deepseek',
        'api_key_anthropic',
        'model_anthropic',
        'api_key_ollama',
        'model_ollama',
        'api_secret',
        'email_method',
        'smtp_host',
        'smtp_port',
        'smtp_user',
        'smtp_pass',
        'smtp_from',
        'smtp_from_name',
        'email_api_key',
        'formsubmit_id',
        'support_email',
        'support_whatsapp',
        'cookie_privacy_url',
        'cookie_law_type',
        'cookie_consent_days',
        'google_client_id',
        'google_client_secret',
        'google_redirect_uri',
        'max_upload_size',
        'log_retention_days',
        'allowed_extensions',
        'form_daily_upload_quota_mb',
        'update_manifest_url',
        'update_manifest_public_key'
    ];

    $checkboxes = [
        'enable_ai_search',
        'require_login_for_search',
        'enable_public_registration',
        'require_email_verification',
        'require_approval_for_editors',
        'allow_change_full_name',
        'enable_comments',
        'enable_cookie_notice',
        'update_allow_sql_migrations'
    ];

    try {
        $pdo->beginTransaction();

        // Upload de Logo (apenas raster seguro, sem SVG para prevenir XSS)
        if (isset($_FILES['logo_upload']) && $_FILES['logo_upload']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['logo_upload']['name'], PATHINFO_EXTENSION));
            $allowedImages = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $imgInfo = @getimagesize($_FILES['logo_upload']['tmp_name']);
            if (in_array($ext, $allowedImages, true) && $imgInfo !== false) {
                $finalFilename = bin2hex(random_bytes(8)) . '_logo_' . time() . '.' . $ext;
                $uploadFullDir = ROOT_PATH . 'uploads/';
                if (!is_dir($uploadFullDir)) {
                    mkdir($uploadFullDir, 0755, true);
                }
                if (move_uploaded_file($_FILES['logo_upload']['tmp_name'], $uploadFullDir . $finalFilename)) {
                    $stmt = $pdo->prepare("INSERT INTO configuracoes (chave, valor) VALUES ('logo_upload_path', :v) ON DUPLICATE KEY UPDATE valor = :v2");
                    $urlVal = BASE_URL . 'uploads/' . $finalFilename;
                    $stmt->execute([':v' => $urlVal, ':v2' => $urlVal]);
                }
            } else {
                throw new Exception('Extensão ou imagem de logo inválida. Use JPG, PNG, GIF ou WEBP.');
            }
        }

        // Upload de Favicon (sem SVG)
        if (isset($_FILES['favicon_upload']) && $_FILES['favicon_upload']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['favicon_upload']['name'], PATHINFO_EXTENSION));
            $allowedFavicon = ['ico', 'png', 'jpg', 'jpeg', 'webp'];
            $validFavicon = in_array($ext, $allowedFavicon, true);
            if ($validFavicon && $ext !== 'ico') {
                $validFavicon = (@getimagesize($_FILES['favicon_upload']['tmp_name']) !== false);
            }
            if ($validFavicon) {
                $finalFilename = bin2hex(random_bytes(8)) . '_favicon_' . time() . '.' . $ext;
                $uploadFullDir = ROOT_PATH . 'uploads/';
                if (!is_dir($uploadFullDir)) {
                    mkdir($uploadFullDir, 0755, true);
                }
                if (move_uploaded_file($_FILES['favicon_upload']['tmp_name'], $uploadFullDir . $finalFilename)) {
                    $stmt = $pdo->prepare("INSERT INTO configuracoes (chave, valor) VALUES ('favicon_url', :v) ON DUPLICATE KEY UPDATE valor = :v2");
                    $urlVal = BASE_URL . 'uploads/' . $finalFilename;
                    $stmt->execute([':v' => $urlVal, ':v2' => $urlVal]);
                }
            } else {
                throw new Exception('Extensão de favicon inválida. Use ICO, PNG, JPG ou WEBP.');
            }
        }

        $stmtUpsert = $pdo->prepare("INSERT INTO configuracoes (chave, valor) VALUES (:k, :v) ON DUPLICATE KEY UPDATE valor = :v2");

        foreach ($fields as $field) {
            if (!isset($_POST[$field])) {
                continue;
            }
            $valor = (string) $_POST[$field];

            if (in_array($field, $sensitiveFields, true) && trim($valor) === '') {
                continue;
            }

            if ($field === 'allowed_extensions') {
                $exts = explode(',', strtolower($valor));
                $blacklist = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phps', 'phar', 'cgi', 'pl', 'py', 'exe', 'sh', 'bat', 'cmd', 'js', 'jsp', 'asp', 'aspx', 'svg', 'html', 'htm'];
                $exts = array_map('trim', $exts);
                $exts = array_unique(array_filter($exts, function ($e) use ($blacklist) {
                    return !in_array($e, $blacklist, true) && $e !== '' && preg_match('/^[a-z0-9]+$/', $e);
                }));
                $valor = implode(',', $exts);
            } elseif (in_array($field, ['max_upload_size', 'log_retention_days', 'cookie_consent_days', 'form_daily_upload_quota_mb'], true)) {
                $valor = (string) max(1, (int) $valor);
            } elseif ($field === 'google_redirect_uri' || $field === 'update_manifest_url') {
                $valor = trim($valor);
                if ($valor !== '' && !filter_var($valor, FILTER_VALIDATE_URL)) {
                    continue;
                }
            }

            $stmtUpsert->execute([':v' => $valor, ':k' => $field, ':v2' => $valor]);
        }

        foreach ($checkboxes as $check) {
            $val = isset($_POST[$check]) ? '1' : '0';
            $stmtUpsert->execute([':v' => $val, ':k' => $check, ':v2' => $val]);
        }

        // Atualizar Redes Sociais
        $pdo->exec("DELETE FROM links_sociais");
        if (isset($_POST['social_nome']) && is_array($_POST['social_nome'])) {
            $stmtSoc = $pdo->prepare("INSERT INTO links_sociais (nome, url, icone, ordem) VALUES (:n, :u, :i, :o)");
            foreach ($_POST['social_nome'] as $idx => $nome) {
                $url = $_POST['social_url'][$idx] ?? '';
                $icone = $_POST['social_icone'][$idx] ?? '';
                if (!empty($nome) && !empty($url) && filter_var($url, FILTER_VALIDATE_URL)) {
                    $stmtSoc->execute([':n' => $nome, ':u' => $url, ':i' => $icone, ':o' => $idx]);
                }
            }
        }

        $pdo->commit();
        getConfig(null); // Invalidar cache de configurações
        registrarLog('SETTINGS UPDATED', __('log_settings_updated'));
        $msg = __('msg_settings_saved');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Erro ao salvar configurações: " . $e->getMessage());
        $erro = __("settings_error_prefix") . $e->getMessage();
    }
}

$configs = [];
$stmt = $pdo->query("SELECT chave, valor FROM configuracoes");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $configs[$row['chave']] = $row['valor'];
}

if (!function_exists('maskedSecretPlaceholder')) {
    function maskedSecretPlaceholder($value)
    {
        if ($value === null || $value === '') {
            return '';
        }

        return str_repeat('*', max(8, min(strlen((string) $value), 16)));
    }
}

$stmtSoc = $pdo->query("SELECT * FROM links_sociais ORDER BY ordem ASC");
$sociais = $stmtSoc->fetchAll(PDO::FETCH_ASSOC);

$siteName = $configs['site_name'] ?? 'Evo KB';
