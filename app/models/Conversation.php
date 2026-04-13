<?php

namespace Baykuz\Models;

class Conversation extends BaseModel
{
    protected $table = 'conversations';
    
    protected $fillable = [
        'company_id', 'contact_id', 'assigned_agent_id', 'channel', 'status',
        'priority', 'subject', 'last_message', 'last_message_at', 'unread_count',
        'is_ai_active', 'ai_summary', 'tags', 'metadata'
    ];
    
    /**
     * Get company conversations
     */
    public function getCompanyConversations($companyId, $filters = [])
    {
        $sql = "SELECT c.*, 
                       ct.name as contact_name, 
                       ct.avatar as contact_avatar,
                       u.name as agent_name
                FROM {$this->table} c
                LEFT JOIN contacts ct ON c.contact_id = ct.id
                LEFT JOIN users u ON c.assigned_agent_id = u.id
                WHERE c.company_id = ?";
        
        $params = [$companyId];
        
        if (!empty($filters['status'])) {
            $sql .= " AND c.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['channel'])) {
            $sql .= " AND c.channel = ?";
            $params[] = $filters['channel'];
        }
        
        if (!empty($filters['assigned_agent_id'])) {
            $sql .= " AND c.assigned_agent_id = ?";
            $params[] = $filters['assigned_agent_id'];
        }
        
        $sql .= " ORDER BY c.last_message_at DESC";
        
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT ?";
            $params[] = $filters['limit'];
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Assign to agent
     */
    public function assignToAgent($conversationId, $agentId)
    {
        return $this->update($conversationId, [
            'assigned_agent_id' => $agentId,
            'status' => 'open'
        ]);
    }
    
    /**
     * Update last message
     */
    public function updateLastMessage($conversationId, $message)
    {
        return $this->update($conversationId, [
            'last_message' => $message,
            'last_message_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Increment unread count
     */
    public function incrementUnread($conversationId)
    {
        $sql = "UPDATE {$this->table} SET unread_count = unread_count + 1 WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$conversationId]);
    }
    
    /**
     * Reset unread count
     */
    public function resetUnread($conversationId)
    {
        return $this->update($conversationId, ['unread_count' => 0]);
    }
    
    /**
     * Close conversation
     */
    public function close($conversationId)
    {
        return $this->update($conversationId, [
            'status' => 'closed',
            'closed_at' => date('Y-m-d H:i:s')
        ]);
    }
}
