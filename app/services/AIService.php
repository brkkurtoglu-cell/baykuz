<?php

namespace Baykuz\Services;

use GuzzleHttp\Client;

class AIService
{
    private $client;
    private $provider;
    
    public function __construct($provider = null)
    {
        $this->client = new Client();
        $this->provider = $provider ?: config('ai.default');
    }
    
    /**
     * Generate reply suggestions
     */
    public function suggestReplies($conversation, $lastMessage, $count = 3)
    {
        $prompt = config('ai.prompts.reply_suggest') . "\n\n";
        $prompt .= "Müşteri mesajı: " . $lastMessage . "\n";
        $prompt .= "{$count} farklı yanıt önerisi ver. Her yanıtı yeni satırda ver.";
        
        $response = $this->generate($prompt);
        
        if ($response) {
            $suggestions = array_filter(explode("\n", trim($response)));
            return array_slice($suggestions, 0, $count);
        }
        
        return [];
    }
    
    /**
     * Analyze personality
     */
    public function analyzePersonality($messages)
    {
        $messageText = implode("\n", array_map(function($msg) {
            return "- " . $msg['content'];
        }, $messages));
        
        $prompt = config('ai.prompts.personality') . "\n\nMesajlar:\n" . $messageText;
        
        $response = $this->generate($prompt);
        
        if ($response) {
            // Try to parse JSON response
            $json = json_decode($response, true);
            if ($json) {
                return $json;
            }
        }
        
        return null;
    }
    
    /**
     * Analyze company from email domain
     */
    public function analyzeCompany($emailDomain)
    {
        $prompt = config('ai.prompts.company') . "\n\nDomain: " . $emailDomain;
        
        return $this->generate($prompt);
    }
    
    /**
     * Analyze sentiment
     */
    public function analyzeSentiment($message)
    {
        $prompt = config('ai.prompts.sentiment') . "\n\nMesaj: " . $message;
        
        $response = $this->generate($prompt);
        
        if ($response) {
            $sentiment = strtolower(trim($response));
            if (in_array($sentiment, ['positive', 'neutral', 'negative'])) {
                return $sentiment;
            }
        }
        
        return 'neutral';
    }
    
    /**
     * Summarize conversation
     */
    public function summarizeConversation($messages)
    {
        $messageText = implode("\n", array_map(function($msg) {
            $sender = $msg['sender_type'] === 'agent' ? 'Agent' : 'Müşteri';
            return "{$sender}: {$msg['content']}";
        }, $messages));
        
        $prompt = "Bu konuşmayı kısa bir paragrafta özetle:\n\n" . $messageText;
        
        return $this->generate($prompt);
    }
    
    /**
     * Translate message
     */
    public function translate($text, $targetLang = 'tr')
    {
        $prompt = "Bu metni {$targetLang} diline çevir. Sadece çeviriyi ver:\n\n" . $text;
        
        return $this->generate($prompt);
    }
    
    /**
     * Auto reply (chatbot mode)
     */
    public function autoReply($customerMessage, $companyContext = '')
    {
        $prompt = "Sen bir müşteri hizmetleri botusun. ";
        
        if ($companyContext) {
            $prompt .= "Firma bilgisi: {$companyContext}\n\n";
        }
        
        $prompt .= "Müşteri: {$customerMessage}\n\n";
        $prompt .= "Yardımcı ve profesyonel bir yanıt ver:";
        
        return $this->generate($prompt);
    }
    
    /**
     * Main generation method - routes to Gemini or Groq
     */
    private function generate($prompt, $retryWithFallback = true)
    {
        try {
            if ($this->provider === 'gemini') {
                return $this->generateWithGemini($prompt);
            } else {
                return $this->generateWithGroq($prompt);
            }
        } catch (\Exception $e) {
            logMessage("AI Error ({$this->provider}): " . $e->getMessage(), 'error');
            
            // Try fallback provider
            if ($retryWithFallback) {
                $fallback = config('ai.fallback');
                if ($fallback && $fallback !== $this->provider) {
                    $this->provider = $fallback;
                    return $this->generate($prompt, false);
                }
            }
            
            return null;
        }
    }
    
    /**
     * Generate with Gemini
     */
    private function generateWithGemini($prompt)
    {
        $apiKey = config('ai.gemini.api_key');
        $model = config('ai.gemini.model');
        
        if (!$apiKey) {
            throw new \Exception('Gemini API key not configured');
        }
        
        $url = config('ai.gemini.base_url') . "/models/{$model}:generateContent?key={$apiKey}";
        
        $response = $this->client->post($url, [
            'json' => [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => config('ai.gemini.temperature'),
                    'maxOutputTokens' => config('ai.gemini.max_tokens'),
                ]
            ]
        ]);
        
        $data = json_decode($response->getBody(), true);
        
        if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            return $data['candidates'][0]['content']['parts'][0]['text'];
        }
        
        return null;
    }
    
    /**
     * Generate with Groq (OpenAI compatible)
     */
    private function generateWithGroq($prompt)
    {
        $apiKey = config('ai.groq.api_key');
        $model = config('ai.groq.model');
        
        if (!$apiKey) {
            throw new \Exception('Groq API key not configured');
        }
        
        $url = config('ai.groq.base_url') . '/chat/completions';
        
        $response = $this->client->post($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'model' => $model,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => config('ai.groq.temperature'),
                'max_tokens' => config('ai.groq.max_tokens'),
            ]
        ]);
        
        $data = json_decode($response->getBody(), true);
        
        if (isset($data['choices'][0]['message']['content'])) {
            return $data['choices'][0]['message']['content'];
        }
        
        return null;
    }
    
    /**
     * Log AI usage
     */
    public function logUsage($companyId, $conversationId, $actionType, $input, $output, $tokensUsed = 0)
    {
        $pdo = db();
        
        $stmt = $pdo->prepare(
            "INSERT INTO ai_logs (company_id, conversation_id, action_type, input_text, output_text, model_used, tokens_used, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        
        $stmt->execute([
            $companyId,
            $conversationId,
            $actionType,
            $input,
            $output,
            $this->provider,
            $tokensUsed
        ]);
    }
}
