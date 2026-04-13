<?php

namespace Baykuz\Models;

class Company extends BaseModel
{
    protected $table = 'companies';
    
    protected $fillable = [
        'name', 'slug', 'email', 'phone', 'logo', 'plan', 'max_agents',
        'max_conversations_monthly', 'ai_credits', 'widget_color', 
        'widget_position', 'widget_greeting', 'webhook_url', 'timezone',
        'subscription_status', 'trial_ends_at', 'subscription_ends_at', 'is_active'
    ];
    
    /**
     * Find by slug
     */
    public function findBySlug($slug)
    {
        return $this->findBy('slug', $slug);
    }
    
    /**
     * Find by API key
     */
    public function findByApiKey($apiKey)
    {
        return $this->findBy('api_key', $apiKey);
    }
    
    /**
     * Update Meta credentials (encrypted)
     */
    public function updateMetaCredentials($companyId, $credentials)
    {
        $encrypted = [];
        
        foreach ($credentials as $key => $value) {
            if (in_array($key, ['meta_app_secret', 'meta_access_token'])) {
                $encrypted[$key] = encrypt($value);
            } else {
                $encrypted[$key] = $value;
            }
        }
        
        return $this->update($companyId, $encrypted);
    }
    
    /**
     * Get Meta credentials (decrypted)
     */
    public function getMetaCredentials($companyId)
    {
        $company = $this->find($companyId);
        
        if (!$company) {
            return null;
        }
        
        return [
            'app_id' => $company['meta_app_id'],
            'app_secret' => $company['meta_app_secret'] ? decrypt($company['meta_app_secret']) : null,
            'access_token' => $company['meta_access_token'] ? decrypt($company['meta_access_token']) : null,
            'phone_id' => $company['whatsapp_phone_id'],
            'business_id' => $company['whatsapp_business_id'],
            'fb_page_id' => $company['fb_page_id'],
            'ig_account_id' => $company['ig_account_id'],
        ];
    }
    
    /**
     * Generate unique API key
     */
    public function generateApiKey($companyId)
    {
        $apiKey = bin2hex(random_bytes(32));
        $this->update($companyId, ['api_key' => $apiKey]);
        return $apiKey;
    }
    
    /**
     * Check AI credits
     */
    public function hasAICredits($companyId)
    {
        $company = $this->find($companyId);
        return $company && $company['ai_credits'] > 0;
    }
    
    /**
     * Decrement AI credits
     */
    public function decrementAICredits($companyId, $amount = 1)
    {
        $sql = "UPDATE {$this->table} SET ai_credits = GREATEST(ai_credits - ?, 0) WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$amount, $companyId]);
    }
}
