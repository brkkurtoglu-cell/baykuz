<?php

namespace Baykuz\Services;

use GuzzleHttp\Client;

class FacebookService
{
    private $client;
    private $pageId;
    private $accessToken;
    private $apiVersion;
    
    public function __construct($pageId, $accessToken)
    {
        $this->client = new Client();
        $this->pageId = $pageId;
        $this->accessToken = $accessToken;
        $this->apiVersion = config('meta.api_version');
    }
    
    /**
     * Send text message
     */
    public function sendText($recipientId, $message)
    {
        return $this->sendMessage([
            'recipient' => ['id' => $recipientId],
            'message' => ['text' => $message]
        ]);
    }
    
    /**
     * Send attachment
     */
    public function sendAttachment($recipientId, $type, $url)
    {
        return $this->sendMessage([
            'recipient' => ['id' => $recipientId],
            'message' => [
                'attachment' => [
                    'type' => $type, // image, video, audio, file
                    'payload' => [
                        'url' => $url,
                        'is_reusable' => true
                    ]
                ]
            ]
        ]);
    }
    
    /**
     * Send quick replies
     */
    public function sendQuickReplies($recipientId, $text, $replies)
    {
        $quickReplies = [];
        foreach ($replies as $reply) {
            $quickReplies[] = [
                'content_type' => 'text',
                'title' => $reply['title'],
                'payload' => $reply['payload']
            ];
        }
        
        return $this->sendMessage([
            'recipient' => ['id' => $recipientId],
            'message' => [
                'text' => $text,
                'quick_replies' => $quickReplies
            ]
        ]);
    }
    
    /**
     * Send generic template (carousel)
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
    
    /**
     * Send typing indicator
     */
    public function sendTypingOn($recipientId)
    {
        return $this->sendSenderAction($recipientId, 'typing_on');
    }
    
    /**
     * Mark as seen
     */
    public function markSeen($recipientId)
    {
        return $this->sendSenderAction($recipientId, 'mark_seen');
    }
    
    /**
     * Send sender action
     */
    private function sendSenderAction($recipientId, $action)
    {
        return $this->sendMessage([
            'recipient' => ['id' => $recipientId],
            'sender_action' => $action
        ]);
    }
    
    /**
     * Send message via API
     */
    private function sendMessage($payload)
    {
        $url = config('meta.urls.graph') . "/{$this->apiVersion}/me/messages";
        
        try {
            $response = $this->client->post($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'query' => [
                    'access_token' => $this->accessToken
                ],
                'json' => $payload
            ]);
            
            $data = json_decode($response->getBody(), true);
            
            return [
                'success' => true,
                'message_id' => $data['message_id'] ?? null
            ];
            
        } catch (\Exception $e) {
            logMessage('Facebook API Error: ' . $e->getMessage(), 'error');
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}
