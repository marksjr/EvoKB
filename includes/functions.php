<?php
require_once __DIR__ . '/../config/env.php';

// Configurações de Segurança de Sessão
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');

// Habilita cookie_secure se estiver usando HTTPS (ou atrás de proxy confiável / APP_HTTPS=true)
if (evokb_is_https_request()) {
    ini_set('session.cookie_secure', 1);
}

if (!defined('EVOKB_SKIP_DB_CONNECT')) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/db.php';
}

// Session timeout (2 horas de inatividade)
$_SESSION_TIMEOUT = 7200;
if (isset($_SESSION['usuario_id']) && isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $_SESSION_TIMEOUT) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    // Não reinicia aqui para forçar redirecionamento no verificarLogin()
}
if (session_status() !== PHP_SESSION_NONE) {
    $_SESSION['last_activity'] = time();
}

function getConfig($key, $default = null)
{
    global $pdo;
    static $cache = null;

    // Permite invalidar o cache passando null como key
    if ($key === null) {
        $cache = null;
        return null;
    }

    // Carrega todas as configurações de uma vez no primeiro acesso
    if ($cache === null) {
        $cache = [];
        try {
            $stmt = $pdo->query("SELECT chave, valor FROM configuracoes");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $cache[$row['chave']] = $row['valor'];
            }
        } catch (Exception $e) {
            // Se falhar, continua com cache vazio
        }
    }

    $valor = array_key_exists($key, $cache) ? $cache[$key] : $default;

    // Hardcoded blacklist for allowed_extensions (Defense in Depth)
    if ($key === 'allowed_extensions' && !empty($valor)) {
        $exts = explode(',', strtolower($valor));
        $blacklist = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phps', 'phar', 'cgi', 'pl', 'py', 'exe', 'sh', 'bat', 'cmd', 'js', 'jsp', 'asp', 'aspx', 'svg', 'svgz', 'html', 'htm', 'xhtml', 'shtml'];
        $exts = array_map('trim', $exts);
        $exts = array_filter($exts, function ($e) use ($blacklist) {
            return !in_array($e, $blacklist) && !empty($e);
        });
        $valor = implode(',', $exts);
    }

    return $valor;
}

// --- Sistema de Tradução Baseado em Arquivos ---
// Captura mudança de idioma via URL (Prioridade Máxima)
if (isset($_GET['lang']) && !empty($_GET['lang'])) {
    $newLang = strtolower(trim($_GET['lang']));
    // Validação básica: apenas letras e números (evita path traversal)
    if (preg_match('/^[a-z0-9_-]+$/', $newLang)) {
        $_SESSION['lang'] = $newLang;
        $_SESSION['lang_fixed'] = true;
    }
}

function carregarTraducoes()
{
    global $traducoesAtuais, $pdo;

    // Se não houver idioma na sessão, busca o padrão do banco
    if (!isset($_SESSION['lang'])) {
        if ($pdo instanceof PDO) {
            try {
                $stmtDef = $pdo->query("SELECT codigo FROM idiomas WHERE padrao = 1 LIMIT 1");
                $defaultLang = $stmtDef->fetchColumn();
                $_SESSION['lang'] = $defaultLang ?: 'pt';
            } catch (Throwable $e) {
                $_SESSION['lang'] = 'pt';
            }
        } else {
            $_SESSION['lang'] = 'pt';
        }
    }

    $langCode = $_SESSION['lang'];
    $arquivo = __DIR__ . "/../lang/$langCode.php";

    if (file_exists($arquivo)) {
        $traducoesAtuais = include $arquivo;
    } else {
        // Fallback para português se o arquivo do idioma escolhido não existir
        $arquivoPt = __DIR__ . "/../lang/pt.php";
        if (file_exists($arquivoPt)) {
            $traducoesAtuais = include $arquivoPt;
        } else {
            $traducoesAtuais = [];
        }
    }
}

function __($chave, $placeholders = [])
{
    global $traducoesAtuais;
    if (empty($traducoesAtuais))
        carregarTraducoes();

    $texto = $traducoesAtuais[$chave] ?? $chave;
    if (!empty($placeholders)) {
        foreach ($placeholders as $k => $v) {
            $texto = str_replace(':' . $k, $v, $texto);
        }
    }
    return $texto;
}

// --- Funções de Segurança ---
function showError($msg)
{
    if (file_exists(__DIR__ . '/../error.php')) {
        header("Location: " . BASE_URL . "error.php?msg=" . urlencode($msg));
        exit;
    }
    die($msg);
}

/**
 * Converte cor hexadecimal (#rrggbb) em tripleta RGB ("R G B") para variáveis CSS do Tailwind compilado.
 */
function hexToRgbTriplet($hex)
{
    $hex = ltrim(trim((string) $hex), '#');
    if (strlen($hex) === 3 && ctype_xdigit($hex)) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return '37 99 235';
    }
    return hexdec(substr($hex, 0, 2)) . ' ' . hexdec(substr($hex, 2, 2)) . ' ' . hexdec(substr($hex, 4, 2));
}

/**
 * Sanitiza HTML com allowlist estrita via HTMLPurifier (quando instalado) + DOMDocument fallback (P0-04).
 */
function sanitizeHtml($html, array $allowedTags = null)
{
    $html = (string) $html;
    if (trim($html) === '') {
        return '';
    }
    if ($allowedTags === null && class_exists('HTMLPurifier')) {
        static $purifier = null;
        if ($purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $cacheDir = (defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__) . DIRECTORY_SEPARATOR)
                . 'storage' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'htmlpurifier';
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0755, true);
            }
            if (is_dir($cacheDir) && is_writable($cacheDir)) {
                $config->set('Cache.SerializerPath', $cacheDir);
            } else {
                $config->set('Cache.DefinitionImpl', null);
            }
            $config->set('HTML.Allowed', 'p[class],br,strong,em,b,i,u,ul[class],ol[class],li[class],h2[id|class],h3[id|class],h4[id|class],code[class],pre[class],blockquote[class],table[class],thead,tbody,tr,th[colspan|rowspan|class],td[colspan|rowspan|class],a[href|target|rel|title|class],img[src|alt|title|width|height|class],hr,span[class],div[class]');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
            $config->set('Attr.AllowedFrameTargets', ['_blank', '_self']);
            $config->set('HTML.TargetNoopener', true);
            $config->set('HTML.TargetNoreferrer', true);
            $config->set('CSS.AllowedProperties', []);
            $config->set('Attr.EnableID', true);
            $purifier = new HTMLPurifier($config);
        }
        return (string) $purifier->purify($html);
    }
    if ($allowedTags === null) {
        $allowedTags = ['p', 'br', 'strong', 'em', 'b', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'code', 'pre', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'a', 'img', 'hr', 'span', 'div'];
    }
    $dropTags = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'option', 'link', 'meta', 'base', 'noscript', 'template'];
    if (!class_exists('DOMDocument')) {
        $allowed = '<' . implode('><', $allowedTags) . '>';
        return strip_tags($html, $allowed);
    }
    $previous = libxml_use_internal_errors(true);
    $doc = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<?xml encoding="UTF-8"><div id="__sanitize_root">' . $html . '</div>';
    $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $xpath = new DOMXPath($doc);
    $root = $xpath->query('//*[@id="__sanitize_root"]')->item(0);
    if (!$root) {
        return '';
    }

    $walk = function (DOMNode $node) use (&$walk, $allowedTags, $dropTags) {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!($child instanceof DOMElement)) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, $dropTags, true)) {
                $node->removeChild($child);
                continue;
            }
            if (!in_array($tag, $allowedTags, true)) {
                $walk($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                $val = trim($attr->value);
                $keep = false;
                if ($tag === 'a' && $name === 'href') {
                    $keep = (bool) preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $val) && !preg_match('/^\s*(javascript|data|vbscript):/i', $val);
                } elseif ($tag === 'a' && $name === 'target') {
                    $keep = in_array($val, ['_blank', '_self'], true);
                } elseif ($tag === 'a' && in_array($name, ['rel', 'title'], true)) {
                    $keep = true;
                } elseif ($tag === 'img' && $name === 'src') {
                    $keep = (bool) preg_match('#^(https?://|/)#i', $val) && !preg_match('/^\s*(javascript|data|vbscript):/i', $val);
                } elseif ($tag === 'img' && in_array($name, ['alt', 'title', 'width', 'height'], true)) {
                    $keep = true;
                } elseif (in_array($tag, ['th', 'td'], true) && in_array($name, ['colspan', 'rowspan'], true)) {
                    $keep = ctype_digit($val) || $val === '';
                } elseif ($name === 'class') {
                    $keep = (bool) preg_match('/^[a-zA-Z0-9_\-\s]+$/', $val);
                }
                if (!$keep) {
                    $child->removeAttribute($attr->name);
                }
            }
            if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }
            $walk($child);
        }
    };
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return $out;
}

/**
 * Sanitiza resposta HTML da IA (tags mínimas, sem atributos).
 */
function sanitizeAiAnswer($html)
{
    $clean = strip_tags((string) $html, '<p><strong><em><ul><li><br>');
    return sanitizeHtml($clean, ['p', 'strong', 'em', 'ul', 'li', 'br']);
}

/**
 * Valida URL de link administrativo (bloqueia javascript:/data:).
 */
function isSafeHref($url)
{
    $url = trim((string) $url);
    if ($url === '') return false;
    return (bool) preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $url) && !preg_match('/^\s*(javascript|data|vbscript):/i', $url);
}

/**
 * Valida código de idioma (sem path traversal, apenas minúsculas/números/_/-).
 */
function validarCodigoIdioma($code)
{
    return is_string($code) && (bool) preg_match('/^[a-z0-9_-]{2,10}$/', $code);
}

/**
 * Retorna caminho absoluto seguro para o arquivo de cache de idioma dentro de lang/.
 */
function caminhoArquivoIdioma($langCode)
{
    $code = strtolower(trim((string) $langCode));
    if (!validarCodigoIdioma($code)) {
        throw new InvalidArgumentException('Código de idioma inválido.');
    }
    $baseDir = realpath(__DIR__ . '/../lang');
    if ($baseDir === false) {
        throw new RuntimeException('Diretório de idiomas não encontrado.');
    }
    $dest = $baseDir . DIRECTORY_SEPARATOR . $code . '.php';
    if (strpos(realpath(dirname($dest)) . DIRECTORY_SEPARATOR, rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) !== 0) {
        throw new InvalidArgumentException('Destino de idioma inválido.');
    }
    return $dest;
}

function gerarCsrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verificarCsrfToken($token)
{
    if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        showError("Erro de validação de segurança (CSRF).");
    }
}

function registrarLog($acao, $detalhes = '')
{
    global $pdo;
    $usuario_nome = $_SESSION['usuario_nome'] ?? 'Sistema';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $pdo->prepare("INSERT INTO logs (usuario_nome, acao, detalhes, ip_origem) VALUES (:u, :a, :d, :i)");
    $stmt->execute([':u' => $usuario_nome, ':a' => $acao, ':d' => $detalhes, ':i' => $ip]);
}

function registrarBusca($termo, $resultadosCount)
{
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO buscas_log (termo, resultados_count, usuario_id, ip) VALUES (:t, :c, :u, :ip)");
        $stmt->execute([
            ':t' => mb_substr(trim((string) $termo), 0, 255),
            ':c' => (int) $resultadosCount,
            ':u' => $_SESSION['usuario_id'] ?? null,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Exception $e) {
        // Analytics não deve quebrar a busca
    }
}

function slugify($text)
{
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    return strtolower($text);
}

function getUserDisplayName($user)
{
    if (!empty($user['nome_completo'])) {
        return $user['nome_completo'];
    }
    return $user['nome'];
}

function ensureUserAvatarColumn()
{
    global $pdo;
    static $checked = false;

    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'avatar'");
        $exists = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$exists) {
            $pdo->exec("ALTER TABLE usuarios ADD COLUMN avatar VARCHAR(255) NULL DEFAULT NULL AFTER nome_completo");
        }
    } catch (Exception $e) {
        error_log('Erro ao verificar/adicionar coluna avatar: ' . $e->getMessage());
    }
}

function ensureTranslationKeysInDatabase($translationsByLang)
{
    global $pdo;
    static $seeded = [];

    if (empty($translationsByLang)) {
        return;
    }

    $cacheKey = md5(json_encode($translationsByLang));
    if (isset($seeded[$cacheKey])) {
        return;
    }
    $seeded[$cacheKey] = true;

    try {
        $pdo->beginTransaction();

        foreach ($translationsByLang as $key => $langs) {
            if (!is_array($langs)) {
                continue;
            }

            $stmtKey = $pdo->prepare("INSERT IGNORE INTO traducao_chaves (chave) VALUES (:chave)");
            $stmtKey->execute([':chave' => $key]);

            $stmtId = $pdo->prepare("SELECT id FROM traducao_chaves WHERE chave = :chave LIMIT 1");
            $stmtId->execute([':chave' => $key]);
            $keyId = $stmtId->fetchColumn();

            if (!$keyId) {
                continue;
            }

            $stmtValue = $pdo->prepare("
                INSERT INTO traducao_valores (chave_id, idioma_codigo, valor)
                VALUES (:chave_id, :idioma_codigo, :valor)
                ON DUPLICATE KEY UPDATE valor = VALUES(valor)
            ");

            foreach ($langs as $langCode => $value) {
                $stmtValue->execute([
                    ':chave_id' => $keyId,
                    ':idioma_codigo' => $langCode,
                    ':valor' => $value,
                ]);
            }
        }

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Erro ao sincronizar chaves de traducao: ' . $e->getMessage());
    }
}

// --- Funções de IA (RAG, Resumo, Tags) ---

function getAIKey($provider)
{
    return getConfig('api_key_' . $provider, '');
}

function getAIModel($provider)
{
    return getConfig('model_' . $provider, '');
}

function configurarSSLCurl($ch)
{
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    // Windows (WAMP/XAMPP) não inclui certificados CA por padrão
    if (PHP_OS_FAMILY === 'Windows') {
        $paths = [
            getenv('SSL_CERT_FILE') ?: null,
            dirname(__DIR__) . '/cacert.pem',
            ini_get('curl.cainfo'),
            ini_get('openssl.cafile'),
        ];
        foreach ($paths as $path) {
            if ($path && file_exists($path)) {
                curl_setopt($ch, CURLOPT_CAINFO, $path);
                break;
            }
        }
    }
}

function processarChamadaIA($systemPrompt, $userPrompt, $provider, $apiKey, $model, $forceJson = false)
{
    if (empty($apiKey))
        return "Erro: Chave de API não configurada para $provider.";

    $breaker = class_exists(\App\Services\AICircuitBreaker::class) ? new \App\Services\AICircuitBreaker() : null;
    if ($breaker && $breaker->isOpen((string) $provider)) {
        return "Erro: Provedor de IA temporariamente indisponível. Tente novamente em instantes.";
    }

    $url = "";
    $headers = ["Content-Type: application/json"];
    $postData = [];

    if ($provider === 'gemini') {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/" . rawurlencode($model) . ":generateContent";
        $headers[] = "x-goog-api-key: $apiKey";
        $postData = [
            "contents" => [
                ["role" => "user", "parts" => [["text" => $systemPrompt . "\n\n" . $userPrompt]]]
            ]
        ];
        if ($forceJson) {
            $postData["generationConfig"] = ["responseMimeType" => "application/json"];
        }
    } elseif ($provider === 'ollama') {
        $url = "https://ollama.com/api/chat";
        $headers[] = "Authorization: Bearer $apiKey";
        $postData = [
            "model" => $model,
            "messages" => [
                ["role" => "system", "content" => $systemPrompt],
                ["role" => "user", "content" => $userPrompt]
            ],
            "stream" => false
        ];
    } elseif (in_array($provider, ['openai', 'groq', 'openrouter', 'grok', 'deepseek'])) {
        $url = "https://api.openai.com/v1/chat/completions";
        if ($provider === 'groq')
            $url = "https://api.groq.com/openai/v1/chat/completions";
        if ($provider === 'openrouter')
            $url = "https://openrouter.ai/api/v1/chat/completions";
        if ($provider === 'grok')
            $url = "https://api.x.ai/v1/chat/completions";
        if ($provider === 'deepseek')
            $url = "https://api.deepseek.com/v1/chat/completions";

        $headers[] = "Authorization: Bearer $apiKey";
        $postData = [
            "model" => $model,
            "messages" => [
                ["role" => "system", "content" => $systemPrompt],
                ["role" => "user", "content" => $userPrompt]
            ]
        ];
        if ($forceJson && in_array($provider, ['openai', 'deepseek', 'groq'])) {
            $postData["response_format"] = ["type" => "json_object"];
        }
    } elseif ($provider === 'anthropic') {
        $url = "https://api.anthropic.com/v1/messages";
        $headers[] = "x-api-key: $apiKey";
        $headers[] = "anthropic-version: 2023-06-01";
        $postData = [
            "model" => $model,
            "max_tokens" => 4096,
            "system" => $systemPrompt,
            "messages" => [
                ["role" => "user", "content" => $userPrompt]
            ]
        ];
    }

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    configurarSSLCurl($ch);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErrno = curl_errno($ch);
    curl_close($ch);

    if ($response === false) {
        if ($breaker) $breaker->recordFailure((string) $provider, 0);
        error_log("AI cURL error ($provider) errno=$curlErrno");
        return "Erro de Conexão cURL";
    }

    if ($httpCode !== 200) {
        if ($breaker) $breaker->recordFailure((string) $provider, $httpCode);
        $decodedErr = json_decode((string) $response, true);
        $errCode = is_array($decodedErr) ? ($decodedErr['error']['code'] ?? $decodedErr['error']['type'] ?? 'unknown') : 'unknown';
        error_log("AI API error ($provider) HTTP $httpCode code=" . (is_scalar($errCode) ? (string) $errCode : 'unknown'));
        return "Erro na API ($httpCode)";
    }

    if ($breaker) $breaker->recordSuccess((string) $provider);

    $res = json_decode($response, true);

    if ($provider === 'gemini') {
        return $res['candidates'][0]['content']['parts'][0]['text'] ?? "Erro ao processar resposta do Gemini.";
    } elseif ($provider === 'anthropic') {
        return $res['content'][0]['text'] ?? "Erro ao processar resposta do Anthropic.";
    } elseif ($provider === 'ollama') {
        return $res['message']['content'] ?? "Erro ao processar resposta do Ollama Cloud.";
    } else {
        return $res['choices'][0]['message']['content'] ?? "Erro ao processar resposta da IA.";
    }
}

/**
 * Verifica se o usuário já tem uma chamada de IA em andamento.
 * Retorna true se pode prosseguir, false se está bloqueado.
 * Usa arquivo de lock temporário por sessão para funcionar entre requests concorrentes.
 */
function adquirirLockIA()
{
    $userId = $_SESSION['usuario_id'] ?? 'anon_' . session_id();
    $lockFile = sys_get_temp_dir() . '/ai_lock_' . md5((string) $userId) . '.lock';

    if (isset($GLOBALS['__ai_lock_handle']) && is_resource($GLOBALS['__ai_lock_handle'])) {
        return false;
    }
    $handle = @fopen($lockFile, 'c+');
    if (!$handle) {
        return false;
    }
    if (!flock($handle, LOCK_EX | LOCK_NB)) {
        fclose($handle);
        return false;
    }
    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, (string) time());
    fflush($handle);
    $GLOBALS['__ai_lock_handle'] = $handle;
    return true;
}

function liberarLockIA()
{
    if (isset($GLOBALS['__ai_lock_handle']) && is_resource($GLOBALS['__ai_lock_handle'])) {
        @flock($GLOBALS['__ai_lock_handle'], LOCK_UN);
        @fclose($GLOBALS['__ai_lock_handle']);
        unset($GLOBALS['__ai_lock_handle']);
    }
}

function gerarResumoComGemini($conteudo)
{
    $provider = getConfig('ai_provider', 'gemini');
    $apiKey = getAIKey($provider);
    $model = getAIModel($provider);

    $systemPrompt = "Você é um assistente que cria resumos executivos curtos e profissionais.";
    $userPrompt = "Resuma o seguinte conteúdo em no máximo 300 caracteres. Retorne APENAS o texto do resumo, sem contagem de caracteres ou comentários:\n\n" . strip_tags($conteudo);

    return processarChamadaIA($systemPrompt, $userPrompt, $provider, $apiKey, $model);
}

function salvarTags($pdo, $artigo_id, $tagsInput)
{
    // Limpa tags atuais do artigo
    $stmtDel = $pdo->prepare("DELETE FROM artigo_tags WHERE artigo_id = :id");
    $stmtDel->execute([':id' => $artigo_id]);

    $tags = array_map('trim', explode(',', $tagsInput));
    foreach ($tags as $tagNome) {
        if (empty($tagNome))
            continue;

        // Busca ou cria a tag
        $stmtTag = $pdo->prepare("SELECT id FROM tags WHERE nome = :n");
        $stmtTag->execute([':n' => $tagNome]);
        $tag_id = $stmtTag->fetchColumn();

        if (!$tag_id) {
            $stmtIns = $pdo->prepare("INSERT INTO tags (nome) VALUES (:n)");
            $stmtIns->execute([':n' => $tagNome]);
            $tag_id = $pdo->lastInsertId();
        }

        // Vincula a tag ao artigo
        $stmtVinculo = $pdo->prepare("INSERT IGNORE INTO artigo_tags (artigo_id, tag_id) VALUES (:aid, :tid)");
        $stmtVinculo->execute([':aid' => $artigo_id, ':tid' => $tag_id]);
    }

    // Também salva na coluna 'tags' da tabela artigos para busca rápida
    $stmtArt = $pdo->prepare("UPDATE artigos SET tags = :t WHERE id = :id");
    $stmtArt->execute([':t' => $tagsInput, ':id' => $artigo_id]);
}

function validarSenhaForte($senha)
{
    if (strlen($senha) < 8)
        return __('pwd_error_min');
    if (!preg_match('/[A-Z]/', $senha))
        return __('pwd_error_upper');
    if (!preg_match('/[0-9]/', $senha))
        return __('pwd_error_number');
    if (!preg_match('/[^a-zA-Z0-9]/', $senha))
        return __('pwd_error_special');
    return true;
}

function enviarEmail($para, $assunto, $mensagemHtml)
{
    $metodo = getConfig('email_method', 'php_mail');
    $fromEmail = getConfig('smtp_from', 'noreply@seusite.com');
    $fromName = getConfig('smtp_from_name', 'Evo KB');

    if ($metodo === 'resend') {
        $apiKey = getConfig('email_api_key');
        if (empty($apiKey))
            return false;

        $url = 'https://api.resend.com/emails';
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ];
        $postData = [
            'from' => "$fromName <$fromEmail>",
            'to' => [$para],
            'subject' => $assunto,
            'html' => $mensagemHtml
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        configurarSSLCurl($ch);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code === 200 || $code === 201;
    }

    if ($metodo === 'formsubmit') {
        $id = getConfig('formsubmit_id');
        if (empty($id))
            return false;

        // FormSubmit é para RECEBIMENTO, então ele envia o conteúdo para o dono do ID.
        // O $para original é ignorado aqui, pois FormSubmit envia para o dono da conta.
        $url = "https://formsubmit.co/ajax/$id";
        $postData = [
            '_subject' => $assunto,
            'mensagem' => strip_tags($mensagemHtml),
            '_captcha' => 'false'
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        configurarSSLCurl($ch);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $res !== false && $code >= 200 && $code < 300;
    }

    if ($metodo === 'smtp') {
        $host = getConfig('smtp_host');
        $port = (int) getConfig('smtp_port', 587);
        $user = getConfig('smtp_user');
        $pass = getConfig('smtp_pass');

        if (empty($host)) {
            return false;
        }

        try {
            $errno = 0;
            $errstr = "";
            $timeout = 10;

            $connectHost = ($port == 465) ? "ssl://$host" : $host;
            $socket = @fsockopen($connectHost, $port, $errno, $errstr, $timeout);
            if (!$socket) {
                error_log("SMTP connect error ($errno): $errstr");
                return false;
            }
            stream_set_timeout($socket, $timeout);

            $getResponse = function ($socket) {
                $res = "";
                while ($str = fgets($socket, 515)) {
                    $res .= $str;
                    if (isset($str[3]) && $str[3] === ' ') {
                        break;
                    }
                }
                return $res;
            };
            $expectCode = function (string $response, array $expectedCodes): bool {
                $code = (int) substr(trim($response), 0, 3);
                return in_array($code, $expectedCodes, true);
            };
            $failSmtp = function ($socket, string $step, string $resp): bool {
                error_log("SMTP failed at {$step}: code=" . substr(trim($resp), 0, 3));
                @fwrite($socket, "QUIT\r\n");
                @fclose($socket);
                return false;
            };

            $ehloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost') ?: 'localhost';
            $resp = $getResponse($socket);
            if (!$expectCode($resp, [220])) return $failSmtp($socket, 'GREETING', $resp);

            fwrite($socket, "EHLO " . $ehloHost . "\r\n");
            $resp = $getResponse($socket);
            if (!$expectCode($resp, [250])) return $failSmtp($socket, 'EHLO', $resp);

            if ($port == 587) {
                fwrite($socket, "STARTTLS\r\n");
                $resp = $getResponse($socket);
                if (!$expectCode($resp, [220])) return $failSmtp($socket, 'STARTTLS', $resp);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    return $failSmtp($socket, 'TLS_HANDSHAKE', '000');
                }
                fwrite($socket, "EHLO " . $ehloHost . "\r\n");
                $resp = $getResponse($socket);
                if (!$expectCode($resp, [250])) return $failSmtp($socket, 'EHLO_TLS', $resp);
            }

            if (!empty($user)) {
                fwrite($socket, "AUTH LOGIN\r\n");
                $resp = $getResponse($socket);
                if (!$expectCode($resp, [334])) return $failSmtp($socket, 'AUTH', $resp);
                fwrite($socket, base64_encode($user) . "\r\n");
                $resp = $getResponse($socket);
                if (!$expectCode($resp, [334])) return $failSmtp($socket, 'AUTH_USER', $resp);
                fwrite($socket, base64_encode($pass) . "\r\n");
                $resp = $getResponse($socket);
                if (!$expectCode($resp, [235])) return $failSmtp($socket, 'AUTH_PASS', $resp);
            }

            $cleanFrom = str_replace(["\r", "\n"], '', $fromEmail);
            $cleanTo = str_replace(["\r", "\n"], '', $para);
            $cleanSubject = str_replace(["\r", "\n"], '', $assunto);
            $cleanFromName = str_replace(["\r", "\n"], '', $fromName);

            fwrite($socket, "MAIL FROM: <$cleanFrom>\r\n");
            $resp = $getResponse($socket);
            if (!$expectCode($resp, [250])) return $failSmtp($socket, 'MAIL_FROM', $resp);

            fwrite($socket, "RCPT TO: <$cleanTo>\r\n");
            $resp = $getResponse($socket);
            if (!$expectCode($resp, [250, 251])) return $failSmtp($socket, 'RCPT_TO', $resp);

            fwrite($socket, "DATA\r\n");
            $resp = $getResponse($socket);
            if (!$expectCode($resp, [354])) return $failSmtp($socket, 'DATA', $resp);

            $header = "To: $cleanTo\r\n";
            $header .= "From: $cleanFromName <$cleanFrom>\r\n";
            $header .= "Subject: $cleanSubject\r\n";
            $header .= "MIME-Version: 1.0\r\n";
            $header .= "Content-type: text/html; charset=UTF-8\r\n";
            $header .= "\r\n";
            fwrite($socket, $header . $mensagemHtml . "\r\n.\r\n");
            $resp = $getResponse($socket);
            if (!$expectCode($resp, [250])) return $failSmtp($socket, 'DATA_END', $resp);

            fwrite($socket, "QUIT\r\n");
            $getResponse($socket);
            fclose($socket);
            return true;
        } catch (Exception $e) {
            error_log("SMTP Error: " . $e->getMessage());
            return false;
        }
    }

    // Fallback: PHP Mail (sanitizar contra header injection)
    $para = str_replace(["\r", "\n"], '', $para);
    $assunto = str_replace(["\r", "\n"], '', $assunto);
    $fromName = str_replace(["\r", "\n"], '', $fromName);
    $fromEmail = str_replace(["\r", "\n"], '', $fromEmail);
    $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: $fromName <$fromEmail>";
    return mail($para, $assunto, $mensagemHtml, $headers);
}

function emailTemplate($title, $bodyHtml, $btnText = '', $btnUrl = '')
{
    $siteName = getConfig('site_name', 'Evo KB');
    $primaryColor = getConfig('primary_color', '#2563eb');
    $footer = __('email_footer', ['site_name' => $siteName]);

    $btnHtml = '';
    if ($btnText && $btnUrl) {
        $btnHtml = "<p style='text-align:center; margin:30px 0;'><a href='" . htmlspecialchars($btnUrl) . "' style='display:inline-block; padding:12px 30px; background:{$primaryColor}; color:#ffffff; text-decoration:none; border-radius:8px; font-weight:bold; font-size:14px;'>{$btnText}</a></p>";
    }

    return "
    <div style='max-width:600px; margin:0 auto; font-family:Arial,sans-serif; color:#1e293b;'>
        <div style='background:{$primaryColor}; padding:20px 30px; border-radius:12px 12px 0 0; text-align:center;'>
            <h1 style='color:#ffffff; margin:0; font-size:20px;'>" . htmlspecialchars($siteName) . "</h1>
        </div>
        <div style='background:#ffffff; padding:30px; border:1px solid #e2e8f0; border-top:none;'>
            <h2 style='color:#0f172a; margin:0 0 15px 0; font-size:18px;'>{$title}</h2>
            <div style='color:#475569; font-size:14px; line-height:1.6;'>{$bodyHtml}</div>
            {$btnHtml}
        </div>
        <div style='background:#f8fafc; padding:15px 30px; border:1px solid #e2e8f0; border-top:none; border-radius:0 0 12px 12px; text-align:center;'>
            <p style='color:#94a3b8; font-size:11px; margin:0;'>{$footer}</p>
        </div>
    </div>";
}

function getBaseUrl()
{
    $appUrl = trim((string) getenv('APP_URL'));
    if ($appUrl !== '' && filter_var($appUrl, FILTER_VALIDATE_URL)) {
        return rtrim($appUrl, '/') . '/';
    }
    $protocol = (function_exists('evokb_is_https_request') && evokb_is_https_request()) ? "https" : "http";
    return $protocol . "://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL;
}

function renderBreadcrumbs($items = [])
{
    $html = '<nav class="flex mb-8 text-sm text-slate-500 dark:text-slate-400" aria-label="Breadcrumb">';
    $html .= '<ol class="inline-flex items-center space-x-1 md:space-x-3">';

    // Home sempre presente no início
    $html .= '<li class="inline-flex items-center">';
    $html .= '<a href="' . BASE_URL . 'admin/dashboard" class="inline-flex items-center dark:hover:text-white transition-colors">';
    $html .= '<i data-lucide="home" class="w-4 h-4 mr-2"></i> ' . __('menu_dashboard');
    $html .= '</a></li>';

    foreach ($items as $label => $url) {
        $html .= '<li aria-current="page"><div class="flex items-center">';
        $html .= '<svg class="w-6 h-6 text-slate-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0-1.414 0z" clip-rule="evenodd"></path></svg>';

        if ($url) {
            $html .= '<a href="' . $url . '" class="ml-1 text-sm font-medium dark:hover:text-white transition-colors">' . htmlspecialchars($label) . '</a>';
        } else {
            $html .= '<span class="ml-1 text-sm font-bold text-zinc-900 dark:text-white">' . htmlspecialchars($label) . '</span>';
        }

        $html .= '</div></li>';
    }

    $html .= '</ol></nav>';
    return $html;
}

function formatarData($data, $incluirHora = false)
{
    if (empty($data))
        return '-';

    $timestamp = strtotime($data);
    $formatoData = getConfig('date_format', 'd/m/Y');

    $formatoHora = 'H:i'; // Padrão 24h

    // Se o formato de data NÃO for o brasileiro (d/m/Y), usa 12h AM/PM
    if ($formatoData !== 'd/m/Y') {
        $formatoHora = 'h:i A';
    }

    $formatoFinal = $formatoData;
    if ($incluirHora) {
        $formatoFinal .= ' ' . $formatoHora;
    }

    return date($formatoFinal, $timestamp);
}

function checkRateLimit($clientKey, $limit = 60, $windowSeconds = 60)
{
    global $pdo;

    // Hash key for privacy/uniformity
    $keyHash = hash('sha256', $clientKey);
    $windowSeconds = max(1, (int) $windowSeconds);
    $limit = max(1, (int) $limit);

    // Garbage collection (1% chance) to clean old records
    if (rand(1, 100) == 1) {
        $pdo->query("DELETE FROM api_rate_limits WHERE reset_at < NOW()");
    }

    // Janela atômica usando somente o relógio do MySQL (evita divergência de timezone PHP x MySQL)
    $stmtUp = $pdo->prepare("
        INSERT INTO api_rate_limits (client_key, hits, reset_at)
        VALUES (:k, 1, DATE_ADD(NOW(), INTERVAL :w SECOND))
        ON DUPLICATE KEY UPDATE
            hits = IF(reset_at < NOW(), 1, hits + 1),
            reset_at = IF(reset_at < NOW(), DATE_ADD(NOW(), INTERVAL :w2 SECOND), reset_at)
    ");
    $stmtUp->execute([':k' => $keyHash, ':w' => $windowSeconds, ':w2' => $windowSeconds]);

    $stmt = $pdo->prepare("SELECT hits FROM api_rate_limits WHERE client_key = :k");
    $stmt->execute([':k' => $keyHash]);
    $hits = (int) $stmt->fetchColumn();

    return $hits <= $limit;
}


/**
 * Retorna o nonce CSP da requisição atual (gerado em public/index.php).
 */
function cspNonce(): string
{
    if (empty($GLOBALS['csp_nonce']) || !is_string($GLOBALS['csp_nonce'])) {
        return '';
    }
    return $GLOBALS['csp_nonce'];
}

/**
 * Retorna o atributo HTML ` nonce="..."` pronto para uso em tags <script>.
 */
function cspNonceAttr(): string
{
    $nonce = cspNonce();
    if ($nonce === '') {
        return '';
    }
    return ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"';
}

/**
 * Injeção central das variáveis de tema (--primary-color / --primary-rgb).
 * Páginas standalone (admin, auth, etc.) não carregam views/layouts/main.php e
 * ficavam com o fallback azul do app.css compilado. Este buffer garante a cor
 * configurada em primary_color em qualquer resposta HTML que inclua functions.php.
 */
if (PHP_SAPI !== 'cli' && !defined('EVOKB_THEME_VARS_BUFFER')) {
    define('EVOKB_THEME_VARS_BUFFER', true);
    ob_start(static function ($html) {
        if (!is_string($html) || $html === '' || stripos($html, '</head>') === false) {
            return $html;
        }
        // Só injetar em respostas HTML (não JSON, binários, downloads)
        foreach (headers_list() as $h) {
            if (stripos($h, 'content-type:') === 0 && stripos($h, 'text/html') === false) {
                return $html;
            }
        }
        // Layout público já declara --primary-rgb no <head>; não duplicar
        // (detecta só declaração '--primary-rgb:', não usos 'var(--primary-rgb, ...)')
        if (preg_match('/--primary-rgb\s*:/', $html)) {
            return $html;
        }
        try {
            $color = (string) getConfig('primary_color', '#2563eb');
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                $color = '#2563eb';
            }
            $rgb = hexToRgbTriplet($color);
        } catch (Throwable $e) {
            return $html;
        }
        $style = '<style>:root{--primary-color:' . htmlspecialchars($color, ENT_QUOTES, 'UTF-8')
            . ';--primary-rgb:' . htmlspecialchars($rgb, ENT_QUOTES, 'UTF-8') . ';}</style>';
        return (string) preg_replace('/<\/head>/i', $style . '</head>', $html, 1);
    });
}
