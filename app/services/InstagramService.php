<?php

namespace Baykuz\Services;

use GuzzleHttp\Client;

class InstagramService
{
    private $client;
    private $igAccountId;
    private $accessToken;
    private $apiVersion;
    
    public function __construct($igAccountId, $accessToken)
    {
        $this->client = new Client();
        $this->igAccountId = $igAccountId;
        $this->accessToken = $accessToken;
        $this->apiVersion = config('meta.api_version');
    }
    
    /**
     * Send text message (Instagram uses same API as Messenger)
     */
    public function sendText($recipientId, $message)
    {
        return $this->sendMessage([
            'recipient' => ['id' => $recipientId],
            'message' => ['text' => $message]
        ]);
    }
    
    /**
     * Send image
     */
    public function sendImage($recipientId, $imageUrl)
    {
        return $this->sendMessage([
            'recipient' => ['id' => $recipientId],
            'message' => [
                'attachment' => [
                    'type' => 'image',
                    'payload' => ['url' => $imageUrl]
                ]
            ]
        ]);
    }
    
    /**
     * Send generic template
     */
    public function sendGenericTemplate($recipientId, $elements)
    {
        return $this->sendMessage([
            'recipient' => ['id' => $recipientId],
            'message' => [
                'attachment' => [
                    'type' => 'template',
                    'payload' => [
                        'template_type' => 'generic',
                        'elements' => $elements
                    ]
                ]
            ]
        ]);
    }
    
    private function sendMessage($payload)
    {
        $url = config('meta.urls.graph') . "/{$this->apiVersion}/me/messages";
        
        try {
            $response = $this->client->post($url, [
                'query' => ['access_token' => $this->accessToken],
                'json' => $payload
            ]);
            
            $data = json_decode($response->getBody(), true);
            return ['success' => true, 'message_id' => $data['message_id'] ?? null];
            
        } catch (\Exception $e) {
            logMessage('Instagram API Error: ' . $e->getMessage(), 'error');
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
