<?php

namespace Baykuz\Models;

class User extends BaseModel
{
    protected $table = 'users';
    
    protected $fillable = [
        'company_id', 'name', 'email', 'password', 'role', 'avatar', 'phone',
        'max_concurrent_chats', 'auto_assign', 'facebook_id', 'google_id', 
        'twitter_id', 'ai_persona', 'is_active'
    ];
    
    /**
     * Find user by email
     */
    public function findByEmail($email)
    {
        return $this->findBy('email', $email);
    }
    
    /**
     * Get company agents
     */
    public function getCompanyAgents($companyId, $onlineOnly = false)
    {
        $conditions = ['company_id' => $companyId, 'role' => 'agent'];
        
        if ($onlineOnly) {
            $conditions['is_online'] = 1;
        }
        
        return $this->where($conditions);
    }
    
    /**
     * Update online status
     */
    public function updateOnlineStatus($userId, $isOnline)
    {
        return $this->update($userId, [
            'is_online' => $isOnline ? 1 : 0,
            'last_seen_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Increment active chats
     */
    public function incrementActiveChats($userId)
    {
        $sql = "UPDATE {$this->table} SET active_chats_count = active_chats_count + 1 WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$userId]);
    }
    
    /**
     * Decrement active chats
     */
    public function decrementActiveChats($userId)
    {
        $sql = "UPDATE {$this->table} SET active_chats_count = GREATEST(active_chats_count - 1, 0) WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$userId]);
    }
    
    /**
     * Get available agent for auto-assignment
     */
    public function getAvailableAgent($companyId)
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE company_id = ? 
                AND role = 'agent'
                AND is_online = 1 
                AND auto_assign = 1
                AND active_chats_count < max_concurrent_chats
                ORDER BY active_chats_count ASC
                LIMIT 1";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$companyId]);
        return $stmt->fetch();
    }
}
