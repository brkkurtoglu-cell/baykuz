<?php

namespace Baykuz\Controllers;

use Baykuz\Models\{Conversation, Message, Contact, User, Company};
use Baykuz\Services\{AIService, WhatsAppService};

class ConversationController
{
    /**
     * List conversations
     */
    public function index()
    {
        if (!isAuthenticated()) {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        
        $user = currentUser();
        $conversationModel = new Conversation();
        
        $filters = [
            'status' => $_GET['status'] ?? null,
            'channel' => $_GET['channel'] ?? null,
            'assigned_agent_id' => $_GET['agent_id'] ?? null,
            'limit' => (int) ($_GET['limit'] ?? 50)
        ];
        
        // Agents only see their own conversations
        if ($user['role'] === 'agent') {
            $filters['assigned_agent_id'] = $user['id'];
        }
        
        $conversations = $conversationModel->getCompanyConversations(
            $user['company_id'],
            array_filter($filters)
        );
        
        jsonResponse($conversations);
    }
    
    /**
     * Get single conversation with messages
     */
    public function show($id)
    {
        if (!isAuthenticated()) {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        
        $user = currentUser();
        $conversationModel = new Conversation();
        $messageModel = new Message();
        
        $conversation = $conversationModel->find($id);
        
        if (!$conversation || $conversation['company_id'] != $user['company_id']) {
            jsonResponse(['error' => 'Conversation not found'], 404);
        }
        
        // Agent check
        if ($user['role'] === 'agent' && $conversation['assigned_agent_id'] != $user['id']) {
            jsonResponse(['error' => 'Access denied'], 403);
        }
        
        // Get messages
        $messages = $messageModel->getConversationMessages($id);
        
        // Mark as read
        $conversationModel->resetUnread($id);
        
        jsonResponse([
            'conversation' => $conversation,
            'messages' => $messages
        ]);
    }
    
    /**
     * Send message
     */
    public function sendMessage()
    {
        if (!isAuthenticated()) {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        
        $user = currentUser();
        $data = json_decode(file_get_contents('php://input'), true);
        
        $conversationId = $data['conversation_id'] ?? null;
        $content = $data['content'] ?? '';
        $type = $data['type'] ?? 'text';
        
        if (!$conversationId || !$content) {
            jsonResponse(['error' => 'Conversation ID and content required'], 400);
        }
        
        $conversationModel = new Conversation();
        $messageModel = new Message();
        
        $conversation = $conversationModel->find($conversationId);
        
        if (!$conversation || $conversation['company_id'] != $user['company_id']) {
            jsonResponse(['error' => 'Conversation not found'], 404);
        }
        
        // Save message to DB
        $messageId = $messageModel->create([
            'conversation_id' => $conversationId,
            'sender_type' => 'agent',
            'sender_id' => $user['id'],
            'message_type' => $type,
            'content' => $content,
            'status' => 'sent'
        ]);
        
        // Update conversation
        $conversationModel->updateLastMessage($conversationId, $content);
        
        // Send via platform API
        $this->sendToPlatform($conversation, $content, $type);
        
        // Pusher notification
        sendPusherEvent(
            "private-company-{$user['company_id']}",
            config('pusher.events.new_message'),
            [
                'conversation_id' => $conversationId,
                'message' => [
                    'id' => $messageId,
                    'content' => $content,
                    'sender' => 'agent',
                    'sender_name' => $user['name']
                ]
            ]
        );
        
        jsonResponse([
            'success' => true,
            'message_id' => $messageId
        ]);
    }
    
    /**
     * Send to platform (WhatsApp/Facebook/etc)
     */
    private function sendToPlatform($conversation, $content, $type)
    {
        $companyModel = new Company();
        $contactModel = new Contact();
        
        $contact = $contactModel->find($conversation['contact_id']);
        
        switch ($conversation['channel']) {
            case 'whatsapp':
                $credentials = $companyModel->getMetaCredentials($conversation['company_id']);
                if ($credentials && $credentials['phone_id'] && $credentials['access_token']) {
                    $whatsapp = new WhatsAppService(
                        $credentials['phone_id'],
                        $credentials['access_token']
                    );
                    $whatsapp->sendText($contact['whatsapp_id'], $content);
                }
                break;
                
            case 'facebook':
            case 'instagram':
                // Similar implementation
                break;
        }
    }
    
    /**
     * Assign to agent
     */
    public function assign()
    {
        if (!isAuthenticated()) {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        
        $user = currentUser();
        
        if ($user['role'] === 'agent') {
            jsonResponse(['error' => 'Only admins can assign conversations'], 403);
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        $conversationId = $data['conversation_id'] ?? null;
        $agentId = $data['agent_id'] ?? null;
        
        if (!$conversationId || !$agentId) {
            jsonResponse(['error' => 'Conversation ID and Agent ID required'], 400);
        }
        
        $conversationModel = new Conversation();
        $userModel = new User();
        
        $conversation = $conversationModel->find($conversationId);
        
        if (!$conversation || $conversation['company_id'] != $user['company_id']) {
            jsonResponse(['error' => 'Conversation not found'], 404);
        }
        
        $agent = $userModel->find($agentId);
        
        if (!$agent || $agent['company_id'] != $user['company_id']) {
            jsonResponse(['error' => 'Agent not found'], 404);
        }
        
        // Update old agent
        if ($conversation['assigned_agent_id']) {
            $userModel->decrementActiveChats($conversation['assigned_agent_id']);
        }
        
        // Assign to new agent
        $conversationModel->assignToAgent($conversationId, $agentId);
        $userModel->incrementActiveChats($agentId);
        
        // Pusher notification
        sendPusherEvent(
            "private-user-{$agentId}",
            config('pusher.events.conversation_assigned'),
            [
                'conversation_id' => $conversationId
            ]
        );
        
        jsonResponse(['success' => true]);
    }
    
    /**
     * Close conversation
     */
    public function close($id)
    {
        if (!isAuthenticated()) {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        
        $user = currentUser();
        $conversationModel = new Conversation();
        
        $conversation = $conversationModel->find($id);
        
        if (!$conversation || $conversation['company_id'] != $user['company_id']) {
            jsonResponse(['error' => 'Conversation not found'], 404);
        }
        
        $conversationModel->close($id);
        
        // Decrement agent active chats
        if ($conversation['assigned_agent_id']) {
            $userModel = new User();
            $userModel->decrementActiveChats($conversation['assigned_agent_id']);
        }
        
        jsonResponse(['success' => true]);
    }
    
    /**
     * Get AI suggestions
     */
    public function getAISuggestions($id)
    {
        if (!isAuthenticated()) {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        
        $user = currentUser();
        $messageModel = new Message();
        
        $messages = $messageModel->getConversationMessages($id, 10);
        
        if (empty($messages)) {
            jsonResponse(['suggestions' => []]);
        }
        
        $lastMessage = end($messages);
        
        if ($lastMessage['sender_type'] !== 'contact') {
            jsonResponse(['suggestions' => []]);
        }
        
        $aiService = new AIService();
        $suggestions = $aiService->suggestReplies([], $lastMessage['content'], 3);
        
        jsonResponse(['suggestions' => $suggestions]);
    }
}
