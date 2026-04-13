<?php

namespace Baykuz\Services;

use GuzzleHttp\Client;

class WhatsAppService
{
    private $client;
    private $phoneId;
    private $accessToken;
    private $apiVersion;
    
    public function __construct($phoneId, $accessToken)
    {
        $this->client = new Client();
        $this->phoneId = $phoneId;
        $this->accessToken = $accessToken;
        $this->apiVersion = config('meta.api_version');
    }
    
    /**
     * Send text message
     */
    public function sendText($to, $message)
    {
        return $this->sendMessage([
            'messaging_product' => 'whatsapp',
            'to' => $this->formatPhoneNumber($to),
            'type' => 'text',
            'text' => [
                'body' => $message
            ]
        ]);
    }
    
    /**
     * Send media message
     */
    public function sendMedia($to, $type, $mediaUrl, $caption = null)
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $this->formatPhoneNumber($to),
            'type' => $type,
            $type => [
                'link' => $mediaUrl
            ]
        ];
        
        if ($caption && in_array($type, ['image', 'video', 'document'])) {
            $payload[$type]['caption'] = $caption;
        }
        
        return $this->sendMessage($payload);
    }
    
    /**
     * Send template message
     */
    public function sendTemplate($to, $templateName, $languageCode, $components = [])
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $this->formatPhoneNumber($to),
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => [
                    'code' => $languageCode
                ]
            ]
        ];
        
        if (!empty($components)) {
            $payload['template']['components'] = $components;
        }
        
        return $this->sendMessage($payload);
    }
    
    /**
     * Send interactive button message
     */
    public function sendButtons($to, $bodyText, $buttons)
    {
        $formattedButtons = [];
        
        foreach ($buttons as $button) {
            $formattedButtons[] = [
                'type' => 'reply',
                'reply' => [
                    'id' => $button['id'],
                    'title' => $button['title']
                ]
            ];
        }
        
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $this->formatPhoneNumber($to),
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button',
                'body' => [
                    'text' => $bodyText
                ],
                'action' => [
                    'buttons' => $formattedButtons
                ]
            ]
        ];
        
        return $this->sendMessage($payload);
    }
    
    /**
     * Send list message
     */
    public function sendList($to, $bodyText, $buttonText, $sections)
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $this->formatPhoneNumber($to),
            'type' => 'interactive',
            'interactive' => [
                'type' => 'list',
                'body' => [
                    'text' => $bodyText
                ],
                'action' => [
                    'button' => $buttonText,
                    'sections' => $sections
                ]
            ]
        ];
        
        return $this->sendMessage($payload);
    }
    
    /**
     * Mark message as read
     */
    public function markAsRead($messageId)
    {
        return $this->sendMessage([
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => $messageId
        ]);
    }
    
    /**
     * Upload media
     */
    public function uploadMedia($filePath, $mimeType)
    {
        $url = config('meta.urls.graph') . "/{$this->apiVersion}/{$this->phoneId}/media";
        
        $response = $this->client->post($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->accessToken,
            ],
            'multipart' => [
                [
                    'name' => 'file',
                    'contents' => fopen($filePath, 'r'),
                ],
                [
                    'name' => 'type',
                    'contents' => $mimeType
                ],
                [
                    'name' => 'messaging_product',
                    'contents' => 'whatsapp'
                ]
            ]
        ]);
        
        $data = json_decode($response->getBody(), true);
        return $data['id'] ?? null;
    }
    
    /**
     * Get media URL
     */
    public function getMediaUrl($mediaId)
    {
        $url = config('meta.urls.graph') . "/{$this->apiVersion}/{$mediaId}";
        
        $response = $this->client->get($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->accessToken,
            ]
        ]);
        
        $data = json_decode($response->getBody(), true);
        return $data['url'] ?? null;
    }
    
    /**
     * Download media
     */
    public function downloadMedia($mediaUrl, $savePath)
    {
        $response = $this->client->get($mediaUrl, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->accessToken,
            ],
            'sink' => $savePath
        ]);
        
        return file_exists($savePath);
    }
    
    /**
     * Create template
     */
    public function createTemplate($wabaId, $templateData)
    {
        $url = config('meta.urls.graph') . "/{$this->apiVersion}/{$wabaId}/message_templates";
        
        $response = $this->client->post($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json',
            ],
            'json' => $templateData
        ]);
        
        return json_decode($response->getBody(), true);
    }
    
    /**
     * Get templates
     */
    public function getTemplates($wabaId, $filters = [])
    {
        $url = config('meta.urls.graph') . "/{$this->apiVersion}/{$wabaId}/message_templates";
        
        $query = array_merge(['fields' => 'name,status,category,language'], $filters);
        
        $response = $this->client->get($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->accessToken,
            ],
            'query' => $query
        ]);
        
        $data = json_decode($response->getBody(), true);
        return $data['data'] ?? [];
    }
    
    /**
     * Send message via API
     */
    private function sendMessage($payload)
    {
        $url = config('meta.urls.graph') . "/{$this->apiVersion}/{$this->phoneId}/messages";
        
        try {
            $response = $this->client->post($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload
            ]);
            
            $data = json_decode($response->getBody(), true);
            
            if (isset($data['messages'][0]['id'])) {
                return [
                    'success' => true,
                    'message_id' => $data['messages'][0]['id']
                ];
            }
            
            return ['success' => false, 'error' => 'Unknown error'];
            
        } catch (\Exception $e) {
            logMessage('WhatsApp API Error: ' . $e->getMessage(), 'error');
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Format phone number to E.164
     */
    private function formatPhoneNumber($phone)
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // If starts with 0, replace with country code (Turkey: 90)
        if (substr($phone, 0, 1) === '0') {
            $phone = '90' . substr($phone, 1);
        }
        
        return $phone;
    }
    
    /**
     * Verify webhook signature
     */
    public static function verifyWebhookSignature($payload, $signature)
    {
        $appSecret = config('meta.webhook_verify_token');
        
        $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $appSecret);
        
        return hash_equals($expectedSignature, $signature);
    }
}
