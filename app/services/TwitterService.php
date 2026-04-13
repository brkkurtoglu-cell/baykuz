<?php

namespace Baykuz\Services;

use Abraham\TwitterOAuth\TwitterOAuth;

class TwitterService
{
    private $connection;
    
    public function __construct($apiKey, $apiSecret, $accessToken, $accessSecret)
    {
        $this->connection = new TwitterOAuth(
            $apiKey,
            $apiSecret,
            $accessToken,
            $accessSecret
        );
    }
    
    /**
     * Send DM
     */
    public function sendDirectMessage($recipientId, $message)
    {
        try {
            $event = [
                'event' => [
                    'type' => 'message_create',
                    'message_create' => [
                        'target' => [
                            'recipient_id' => $recipientId
                        ],
                        'message_data' => [
                            'text' => $message
                        ]
                    ]
                ]
            ];
            
            $result = $this->connection->post('direct_messages/events/new', $event, true);
            
            return [
                'success' => true,
                'event_id' => $result->event->id ?? null
            ];
            
        } catch (\Exception $e) {
            logMessage('Twitter API Error: ' . $e->getMessage(), 'error');
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Send DM with media
     */
    public function sendDirectMessageWithMedia($recipientId, $message, $mediaUrl)
    {
        try {
            // Upload media first
            $media = $this->connection->upload('media/upload', ['media' => $mediaUrl]);
            
            $event = [
                'event' => [
                    'type' => 'message_create',
                    'message_create' => [
                        'target' => ['recipient_id' => $recipientId],
                        'message_data' => [
                            'text' => $message,
                            'attachment' => [
                                'type' => 'media',
                                'media' => [
                                    'id' => $media->media_id_string
                                ]
                            ]
                        ]
                    ]
                ]
            ];
            
            $result = $this->connection->post('direct_messages/events/new', $event, true);
            
            return ['success' => true, 'event_id' => $result->event->id ?? null];
            
        } catch (\Exception $e) {
            logMessage('Twitter Media Error: ' . $e->getMessage(), 'error');
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Get DM events
     */
    public function getDirectMessages($count = 50)
    {
        try {
            $result = $this->connection->get('direct_messages/events/list', [
                'count' => $count
            ]);
            
            return $result->events ?? [];
            
        } catch (\Exception $e) {
            logMessage('Twitter Get DMs Error: ' . $e->getMessage(), 'error');
            return [];
        }
    }
    
    /**
     * Mark as read (typing indicator)
     */
    public function indicateTyping($recipientId)
    {
        try {
            $event = [
                'event' => [
                    'type' => 'message_create',
                    'message_create' => [
                        'target' => ['recipient_id' => $recipientId],
                        'message_data' => [
                            'text' => ''
                        ]
                    ]
                ]
            ];
            
            $this->connection->post('direct_messages/indicate_typing', $event, true);
            return true;
            
        } catch (\Exception $e) {
            return false;
        }
    }
}
