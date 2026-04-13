<?php

namespace Baykuz\Controllers;

use Baykuz\Models\{Company, User, Conversation, Message, Contact};

class DashboardController
{
    /**
     * Show dashboard based on role
     */
    public function index()
    {
        if (!isAuthenticated()) {
            redirect('/login.php');
        }
        
        $user = currentUser();
        
        if ($user['role'] === 'super_admin') {
            $this->superAdminDashboard();
        } elseif ($user['role'] === 'admin') {
            $this->adminDashboard();
        } else {
            $this->agentDashboard();
        }
    }
    
    /**
     * Super Admin Dashboard
     */
    private function superAdminDashboard()
    {
        $companyModel = new Company();
        $userModel = new User();
        $conversationModel = new Conversation();
        
        $stats = [
            'total_companies' => $companyModel->count(),
            'active_companies' => $companyModel->count(['is_active' => 1]),
            'total_users' => $userModel->count(),
            'total_conversations' => $conversationModel->count(),
            'conversations_today' => $conversationModel->count([
                'DATE(created_at)' => date('Y-m-d')
            ])
        ];
        
        $companies = $companyModel->all(10);
        
        require __DIR__ . '/../views/admin/super-dashboard.php';
    }
    
    /**
     * Company Admin Dashboard
     */
    private function adminDashboard()
    {
        $user = currentUser();
        
        $conversationModel = new Conversation();
        $messageModel = new Message();
        $contactModel = new Contact();
        $userModel = new User();
        
        $stats = [
            'total_conversations' => $conversationModel->count(['company_id' => $user['company_id']]),
            'open_conversations' => $conversationModel->count([
                'company_id' => $user['company_id'],
                'status' => 'open'
            ]),
            'total_contacts' => $contactModel->count(['company_id' => $user['company_id']]),
            'total_agents' => $userModel->count([
                'company_id' => $user['company_id'],
                'role' => 'agent'
            ]),
            'online_agents' => $userModel->count([
                'company_id' => $user['company_id'],
                'role' => 'agent',
                'is_online' => 1
            ]),
            'messages_today' => $messageModel->query(
                "SELECT COUNT(*) as count FROM messages m
                 INNER JOIN conversations c ON m.conversation_id = c.id
                 WHERE c.company_id = ? AND DATE(m.created_at) = ?",
                [$user['company_id'], date('Y-m-d')]
            )[0]['count'] ?? 0
        ];
        
        // Recent conversations
        $recentConversations = $conversationModel->getCompanyConversations(
            $user['company_id'],
            ['limit' => 10]
        );
        
        // Channel breakdown
        $channelStats = $conversationModel->query(
            "SELECT channel, COUNT(*) as count 
             FROM conversations 
             WHERE company_id = ? 
             GROUP BY channel",
            [$user['company_id']]
        );
        
        require __DIR__ . '/../views/user/dashboard.php';
    }
    
    /**
     * Agent Dashboard
     */
    private function agentDashboard()
    {
        $user = currentUser();
        
        $conversationModel = new Conversation();
        
        $stats = [
            'my_conversations' => $conversationModel->count([
                'assigned_agent_id' => $user['id'],
                'status' => 'open'
            ]),
            'pending_conversations' => $conversationModel->count([
                'company_id' => $user['company_id'],
                'status' => 'pending'
            ])
        ];
        
        // My assigned conversations
        $myConversations = $conversationModel->getCompanyConversations(
            $user['company_id'],
            [
                'assigned_agent_id' => $user['id'],
                'limit' => 20
            ]
        );
        
        require __DIR__ . '/../views/user/agent-dashboard.php';
    }
    
    /**
     * Get dashboard stats (AJAX)
     */
    public function getStats()
    {
        if (!isAuthenticated()) {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        
        $user = currentUser();
        $conversationModel = new Conversation();
        
        // Real-time stats
        $stats = [
            'open_conversations' => $conversationModel->count([
                'company_id' => $user['company_id'],
                'status' => 'open'
            ]),
            'unassigned' => $conversationModel->count([
                'company_id' => $user['company_id'],
                'assigned_agent_id' => null,
                'status' => 'open'
            ])
        ];
        
        jsonResponse($stats);
    }
}
