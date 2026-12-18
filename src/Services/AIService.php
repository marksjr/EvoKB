<?php

namespace App\Services;

class AIService
{
    /**
     * Obtém a chave de API para o provedor especificado.
     */
    public static function getKey($provider)
    {
        return getConfig('api_key_' . $provider, '');
    }

    /**
     * Obtém o modelo para o provedor especificado.
     */
    public static function getModel($provider)
    {
        return getConfig('model_' . $provider, '');
    }

    /**
     * Processa uma chamada genérica para APIs de IA.
     */
    public static function call($systemPrompt, $userPrompt, $provider = null)
    {
        if (!$provider) {
            $provider = getConfig('ai_provider', 'gemini');
        }

        $apiKey = self::getKey($provider);
        $model = self::getModel($provider);

        if (empty($apiKey)) {
            return "Erro: Chave de API não configurada para $provider.";
        }

        $breaker = new AICircuitBreaker();
        if ($breaker->isOpen($provider)) {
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
                    ["role" => "user", "parts" => [["text" => $systemPrompt . "

" . $userPrompt]]]
                ]
            ];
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
            if ($provider === 'groq') $url = "https://api.groq.com/openai/v1/chat/completions";
            if ($provider === 'openrouter') $url = "https://openrouter.ai/api/v1/chat/completions";
            if ($provider === 'grok') $url = "https://api.x.ai/v1/chat/completions";
            if ($provider === 'deepseek') $url = "https://api.deepseek.com/v1/chat/completions";

            $headers[] = "Authorization: Bearer $apiKey";
            $postData = [
                "model" => $model,
                "messages" => [
                    ["role" => "system", "content" => $systemPrompt],
                    ["role" => "user", "content" => $userPrompt]
                ]
            ];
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
            $breaker->recordFailure($provider, 0);
            error_log("AI cURL error ($provider) errno=$curlErrno");
            return "Erro de Conexão cURL";
        }

        if ($httpCode !== 200) {
            $breaker->recordFailure($provider, $httpCode);
            $decodedErr = json_decode((string) $response, true);
            $errCode = is_array($decodedErr) ? ($decodedErr['error']['code'] ?? $decodedErr['error']['type'] ?? 'unknown') : 'unknown';
            error_log("AI API error ($provider) HTTP $httpCode code=" . (is_scalar($errCode) ? (string) $errCode : 'unknown'));
            return "Erro na API ($httpCode)";
        }

        $breaker->recordSuccess($provider);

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
     * Atalho para gerar resumo.
     */
    public static function summarize($content)
    {
        $systemPrompt = "Você é um assistente que cria resumos executivos curtos e profissionais.";
        $userPrompt = "Resuma o seguinte conteúdo em no máximo 300 caracteres. Retorne APENAS o texto do resumo, sem contagem de caracteres ou comentários:

" . strip_tags($content);

        return self::call($systemPrompt, $userPrompt);
    }
}
