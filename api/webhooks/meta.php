<?php
/**
 * Baykuş - Meta Webhook Handler
 * WhatsApp Business API, Facebook Messenger, Instagram DM
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use Baykuz\Models\{Company, Contact, Conversation, Message};
use Baykuz\Services\{AIService, PusherService};

loadEnv();

// Webhook verification (Meta setup)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $mode = $_GET['hub_mode'] ?? '';
    $token = $_GET['hub_verify_token'] ?? '';
    $challenge = $_GET['hub_challenge'] ?? '';
    
    $verifyToken = config('meta.webhook_verify_token');
    
    if ($mode === 'subscribe' && $token === $verifyToken) {
        echo $challenge;
        exit;
    }
    
    http_response_code(403);
    exit;
}

// Handle webhook events
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = file_get_contents('php://input');
    $signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
    
    // Verify signature
    if (!verifyMetaSignature($payload, $signature)) {
        logMessage('Invalid webhook signature', 'error');
        http_response_code(403);
        exit;
    }
    
    $data = json_decode($payload, true);
    
    // Log webhook
    logWebhook('meta', $payload);
    
    // Process each entry
    foreach ($data['entry'] ?? [] as $entry) {
        $changes = $entry['changes'] ?? [];
        
        foreach ($changes as $change) {
            $field = $change['field'] ?? '';
            $value = $change['value'] ?? [];
            
            switch ($field) {
                case 'messages':
                    handleWhatsAppMessage($value);
                    break;
                    
                case 'messaging':
                    handleMessengerMessage($value);
                    break;
                    
                case 'message_template_status_update':
                    handleTemplateStatusUpdate($value);
                    break;
            }
        }
    }
    
    http_response_code(200);
    echo json_encode(['status' => 'ok']);
    exit;
}

/**
 * Handle WhatsApp message
 */
function handleWhatsAppMessage($value) {
    $messages = $value['messages'] ?? [];
    $phoneId = $value['metadata']['phone_number_id'] ?? null;
    
    if (!$phoneId) return;
    
    // Find company by phone_id
    $companyModel = new Company();
    $company = $companyModel->findBy('whatsapp_phone_id', $phoneId);
    
    if (!$company) {
        logMessage("Company not found for phone_id: {$phoneId}", 'warning');
        return;
    }
    
    foreach ($messages as $msg) {
        $from = $msg['from'] ?? '';
        $messageId = $msg['id'] ?? '';
        $type = $msg['type'] ?? 'text';
        $timestamp = $msg['timestamp'] ?? time();
        
        // Find or create contact
        $contactModel = new Contact();
        $contact = $contactModel->findBy('whatsapp_id', $from);
        
        if (!$contact) {
            $profileName = $value['contacts'][0]['profile']['name'] ?? 'Unknown';
            
            $contactId = $contactModel->create([
                'company_id' => $company['id'],
                'name' => $profileName,
                'phone' => $from,
                'whatsapp_id' => $from,
                'last_message_at' => date('Y-m-d H:i:s', $timestamp)
            ]);
            
            $contact = $contactModel->find($contactId);
        } else {
            $contactModel->update($contact['id'], [
                'last_message_at' => date('Y-m-d H:i:s', $timestamp)
            ]);
        }
        
        // Find or create conversation
        $conversationModel = new Conversation();
        $conversation = $conversationModel->findBy('contact_id', $contact['id']) 
                        ?: $conversationModel->where(['contact_id' => $contact['id'], 'status' => 'open']);
        
        if (!$conversation) {
            // Create new conversation
            $conversationId = $conversationModel->create([
                'company_id' => $company['id'],
                'contact_id' => $contact['id'],
                'channel' => 'whatsapp',
                'status' => 'open',
                'last_message_at' => date('Y-m-d H:i:s', $timestamp)
            ]);
            
            $conversation = $conversationModel->find($conversationId);
            
            // Auto-assign to available agent
            $userModel = new \Baykuz\Models\User();
            $agent = $userModel->getAvailableAgent($company['id']);
            
            if ($agent) {
                $conversationModel->assignToAgent($conversationId, $agent['id']);
                $userModel->incrementActiveChats($agent['id']);
            }
        } else {
            $conversationId = $conversation['id'];
        }
        
        // Extract message content
        $content = extractMessageContent($msg, $type);
        
        // Save message
        $messageModel = new Message();
        $messageId = $messageModel->create([
            'conversation_id' => $conversationId,
            'sender_type' => 'contact',
            'sender_id' => $contact['id'],
            'message_type' => $type,
            'content' => $content['text'],
            'media_url' => $content['media_url'],
            'media_mime_type' => $content['mime_type'],
            'external_id' => $messageId,
            'status' => 'delivered',
            'created_at' => date('Y-m-d H:i:s', $timestamp)
        ]);
        
        // Update conversation
        $conversationModel->updateLastMessage($conversationId, $content['text']);
        $conversationModel->incrementUnread($conversationId);
        
        // AI suggestions (if enabled)
        if ($company['ai_credits'] > 0 && config('ai.features.reply_suggestions')) {
            $aiService = new AIService();
            $suggestions = $aiService->suggestReplies($conversation, $content['text']);
            $sentiment = $aiService->analyzeSentiment($content['text']);
            
            if ($suggestions) {
                $messageModel->updateAISuggestions($messageId, json_encode($suggestions), $sentiment);
                
                $companyModel->decrementAICredits($company['id']);
            }
        }
        
        // Send Pusher notification to agent
        sendPusherEvent(
            "private-company-{$company['id']}",
            config('pusher.events.new_message'),
            [
                'conversation_id' => $conversationId,
                'message' => [
                    'id' => $messageId,
                    'content' => $content['text'],
                    'sender' => 'contact',
                    'type' => $type
                ]
            ]
        );
        
        // Queue webhook notification
        if ($company['webhook_url']) {
            queueJob('webhooks', [
                'url' => $company['webhook_url'],
                'event' => 'message.received',
                'data' => [
                    'conversation_id' => $conversationId,
                    'message_id' => $messageId
                ]
            ]);
        }
    }
    
    // Handle status updates (read receipts)
    $statuses = $value['statuses'] ?? [];
    
    foreach ($statuses as $status) {
        $messageId = $status['id'] ?? '';
        $statusValue = $status['status'] ?? '';
        
        $messageModel = new Message();
        $message = $messageModel->findBy('external_id', $messageId);
        
        if ($message) {
            if ($statusValue === 'delivered') {
                $messageModel->markAsDelivered($message['id']);
            } elseif ($statusValue === 'read') {
                $messageModel->markAsRead($message['id']);
            }
        }
    }
}

/**
 * Handle Messenger/Instagram message
 */
function handleMessengerMessage($value) {
    // Similar to WhatsApp but with different structure
    // Implementation would be similar
}

/**
 * Handle template status update
 */
function handleTemplateStatusUpdate($value) {
    $templateName = $value['message_template_name'] ?? '';
    $event = $value['event'] ?? '';
    $reason = $value['reason'] ?? null;
    
    $pdo = db();
    
    $stmt = $pdo->prepare(
        "UPDATE message_templates 
         SET status = ?, rejection_reason = ? 
         WHERE name = ?"
    );
    
    $newStatus = match($event) {
        'APPROVED' => 'approved',
        'REJECTED' => 'rejected',
        'PAUSED' => 'paused',
        'DISABLED' => 'disabled',
        default => 'pending'
    };
    
    $stmt->execute([$newStatus, $reason, $templateName]);
}

/**
 * Extract message content based on type
 */
function extractMessageContent($msg, $type) {
    $result = [
        'text' => null,
        'media_url' => null,
        'mime_type' => null
    ];
    
    switch ($type) {
        case 'text':
            $result['text'] = $msg['text']['body'] ?? '';
            break;
            
        case 'image':
        case 'video':
        case 'audio':
        case 'document':
            $result['text'] = $msg[$type]['caption'] ?? "[{$type}]";
            $result['media_url'] = $msg[$type]['id'] ?? null;
            $result['mime_type'] = $msg[$type]['mime_type'] ?? null;
            break;
            
        case 'location':
            $lat = $msg['location']['latitude'] ?? '';
            $lng = $msg['location']['longitude'] ?? '';
            $result['text'] = "[Location: {$lat}, {$lng}]";
            break;
            
        case 'interactive':
            $result['text'] = $msg['interactive']['button_reply']['title'] ?? 
                              $msg['interactive']['list_reply']['title'] ?? 
                              '[Interactive response]';
            break;
            
        default:
            $result['text'] = "[Unsupported message type: {$type}]";
    }
    
    return $result;
}

/**
 * Verify Meta webhook signature
 */
function verifyMetaSignature($payload, $signature) {
    $appSecret = getenv('META_APP_SECRET') ?: config('meta.webhook_verify_token');
    
    if (!$appSecret || !$signature) {
        return false;
    }
    
    $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $appSecret);
    
    return hash_equals($expectedSignature, $signature);
}

/**
 * Log webhook to database
 */
function logWebhook($platform, $payload) {
    $pdo = db();
    
    $stmt = $pdo->prepare(
        "INSERT INTO webhook_logs (platform, event_type, payload, status, created_at) 
         VALUES (?, 'incoming', ?, 'success', NOW())"
    );
    
    $stmt->execute([$platform, $payload]);
}
