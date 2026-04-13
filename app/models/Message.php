<?php

namespace Baykuz\Models;

class Message extends BaseModel
{
    protected $table = 'messages';
    
    protected $fillable = [
        'conversation_id', 'sender_type', 'sender_id', 'message_type', 'content',
        'media_url', 'media_mime_type', 'media_size', 'thumbnail_url', 'external_id',
        'reply_to_id', 'status', 'error_message', 'metadata', 'ai_suggested_reply',
        'ai_sentiment', 'is_internal_note'
    ];
    
    /**
     * Get conversation messages
     */
    public function getConversationMessages($conversationId, $limit = 50)
    {
        $sql = "SELECT m.*, 
                       CASE 
                           WHEN m.sender_type = 'agent' THEN u.name
                           WHEN m.sender_type = 'contact' THEN c.name
                           ELSE NULL
                       END as sender_name
                FROM {$this->table} m
                LEFT JOIN users u ON m.sender_type = 'agent' AND m.sender_id = u.id
                LEFT JOIN contacts c ON m.sender_type = 'contact' AND m.sender_id = c.id
                WHERE m.conversation_id = ?
                ORDER BY m.created_at ASC
                LIMIT ?";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$conversationId, $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Mark as delivered
     */
    public function markAsDelivered($messageId)
    {
        return $this->update($messageId, ['status' => 'delivered']);
    }
    
    /**
     * Mark as read
     */
    public function markAsRead($messageId)
    {
        return $this->update($messageId, ['status' => 'read']);
    }
    
    /**
     * Update AI suggestions
     */
    public function updateAISuggestions($messageId, $suggestions, $sentiment = null)
    {
        $data = ['ai_suggested_reply' => $suggestions];
        
        if ($sentiment) {
            $data['ai_sentiment'] = $sentiment;
        }
        
        return $this->update($messageId, $data);
    }
}
