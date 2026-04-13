<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konuşma - Baykuş</title>
    <link rel="stylesheet" href="/assets/css/landing.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
        .conversation-layout { display: flex; height: calc(100vh - 120px); }
        .conversation-sidebar { width: 350px; border-right: 1px solid rgba(255,255,255,0.05); overflow-y: auto; }
        .conversation-main { flex: 1; display: flex; flex-direction: column; }
        .conversation-header { padding: 20px 24px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center; }
        .conversation-messages { flex: 1; padding: 24px; overflow-y: auto; display: flex; flex-direction: column; gap: 16px; }
        .conversation-input { padding: 20px 24px; border-top: 1px solid rgba(255,255,255,0.05); }
        
        .conversation-item { padding: 16px; cursor: pointer; border-bottom: 1px solid rgba(255,255,255,0.05); transition: background 0.2s; }
        .conversation-item:hover { background: rgba(0,255,157,0.02); }
        .conversation-item.active { background: rgba(0,255,157,0.05); border-left: 3px solid #00ff9d; }
        .conversation-item-header { display: flex; justify-content: space-between; margin-bottom: 8px; }
        .conversation-item-name { font-weight: 600; }
        .conversation-item-time { font-size: 12px; color: #a0a0a0; }
        .conversation-item-preview { font-size: 14px; color: #a0a0a0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .conversation-item-badge { background: #00ff9d; color: #000; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; }
        
        .message-bubble { max-width: 70%; padding: 12px 16px; border-radius: 16px; }
        .message-incoming { align-self: flex-start; background: #1a1a2e; }
        .message-outgoing { align-self: flex-end; background: linear-gradient(135deg, #00ff9d 0%, #00d4ff 100%); color: #000; }
        .message-time { font-size: 11px; margin-top: 4px; opacity: 0.7; }
        
        .input-wrapper { display: flex; gap: 12px; }
        .input-wrapper input { flex: 1; padding: 14px 20px; background: #1a1a2e; border: 1px solid rgba(255,255,255,0.1); border-radius: 24px; color: #e8e8e8; }
        .input-wrapper button { padding: 0 24px; }
        
        .ai-suggestions { display: flex; gap: 8px; margin-bottom: 12px; flex-wrap: wrap; }
        .ai-suggestion { padding: 8px 16px; background: rgba(0,255,157,0.1); border: 1px solid rgba(0,255,157,0.3); border-radius: 16px; font-size: 13px; cursor: pointer; transition: all 0.2s; }
        .ai-suggestion:hover { background: rgba(0,255,157,0.2); transform: translateY(-1px); }
        
        .contact-info { display: flex; align-items: center; gap: 12px; }
        .contact-info .avatar { width: 40px; height: 40px; }
        .contact-name { font-weight: 600; font-size: 16px; }
        .contact-status { font-size: 13px; color: #a0a0a0; }
        
        .action-buttons { display: flex; gap: 8px; }
        .action-btn { padding: 8px 16px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; cursor: pointer; font-size: 14px; }
        .action-btn:hover { background: rgba(255,255,255,0.1); }
    </style>
</head>
<body class="dashboard-body">
    <?php include __DIR__ . '/../layouts/sidebar.php'; ?>
    
    <main class="main-content">
        <header class="content-header">
            <h1>Konuşmalar</h1>
            <div class="header-actions">
                <input type="search" placeholder="Ara..." style="padding: 8px 16px; background: #1a1a2e; border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; color: #e8e8e8;">
            </div>
        </header>
        
        <div class="conversation-layout">
            <!-- Conversation List -->
            <div class="conversation-sidebar">
                <?php foreach ($conversations ?? [] as $conv): ?>
                <div class="conversation-item <?php echo $conv['id'] == $_GET['id'] ? 'active' : ''; ?>" 
                     onclick="window.location='/conversation.php?id=<?php echo $conv['id']; ?>'">
                    <div class="conversation-item-header">
                        <span class="conversation-item-name"><?php echo htmlspecialchars($conv['contact_name'] ?? 'Unknown'); ?></span>
                        <span class="conversation-item-time"><?php echo timeAgo($conv['updated_at']); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div class="conversation-item-preview"><?php echo truncate($conv['last_message'] ?? '', 50); ?></div>
                        <?php if ($conv['unread_count'] > 0): ?>
                        <span class="conversation-item-badge"><?php echo $conv['unread_count']; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Conversation Main -->
            <div class="conversation-main">
                <!-- Header -->
                <div class="conversation-header">
                    <div class="contact-info">
                        <div class="avatar"><?php echo substr($conversation['contact_name'] ?? 'U', 0, 1); ?></div>
                        <div>
                            <div class="contact-name"><?php echo htmlspecialchars($conversation['contact_name'] ?? 'Unknown'); ?></div>
                            <div class="contact-status">
                                <span class="channel-badge <?php echo $conversation['channel']; ?>"><?php echo strtoupper($conversation['channel']); ?></span>
                                • <?php echo ucfirst($conversation['status'] ?? 'open'); ?>
                            </div>
                        </div>
                    </div>
                    <div class="action-buttons">
                        <button class="action-btn" onclick="assignAgent()">Agent Ata</button>
                        <button class="action-btn" onclick="closeConversation()">Kapat</button>
                    </div>
                </div>
                
                <!-- Messages -->
                <div class="conversation-messages" id="messages">
                    <?php foreach ($messages ?? [] as $msg): ?>
                    <div class="message-bubble message-<?php echo $msg['sender_type'] === 'contact' ? 'incoming' : 'outgoing'; ?>">
                        <div><?php echo nl2br(htmlspecialchars($msg['content'])); ?></div>
                        <div class="message-time"><?php echo date('H:i', strtotime($msg['created_at'])); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Input -->
                <div class="conversation-input">
                    <div class="ai-suggestions" id="aiSuggestions" style="display: none;"></div>
                    <div class="input-wrapper">
                        <input type="text" id="messageInput" placeholder="Mesajınızı yazın..." 
                               onkeypress="if(event.key==='Enter') sendMessage()">
                        <button class="btn-primary" onclick="sendMessage()">Gönder</button>
                        <button class="btn-secondary" onclick="getAISuggestions()">🤖 AI</button>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script>
        const conversationId = <?php echo $_GET['id'] ?? 'null'; ?>;
        
        // Pusher setup
        const pusher = new Pusher('<?php echo getenv("PUSHER_KEY"); ?>', {
            cluster: '<?php echo getenv("PUSHER_CLUSTER") ?: "eu"; ?>'
        });
        
        const channel = pusher.subscribe('conversation-' + conversationId);
        channel.bind('new_message', function(data) {
            addMessageToUI(data.message);
        });
        
        // Send message
        async function sendMessage() {
            const input = document.getElementById('messageInput');
            const content = input.value.trim();
            if (!content) return;
            
            input.value = '';
            
            const response = await fetch('/api/v1/conversations/' + conversationId + '/messages', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ content, type: 'text' })
            });
            
            if (response.ok) {
                const data = await response.json();
                addMessageToUI({ content, sender_type: 'agent', created_at: new Date().toISOString() });
            }
        }
        
        // Add message to UI
        function addMessageToUI(message) {
            const messagesDiv = document.getElementById('messages');
            const bubble = document.createElement('div');
            bubble.className = 'message-bubble message-' + (message.sender_type === 'contact' ? 'incoming' : 'outgoing');
            bubble.innerHTML = `
                <div>${message.content}</div>
                <div class="message-time">${new Date(message.created_at).toLocaleTimeString('tr-TR', {hour: '2-digit', minute: '2-digit'})}</div>
            `;
            messagesDiv.appendChild(bubble);
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        }
        
        // Get AI suggestions
        async function getAISuggestions() {
            const response = await fetch('/api/v1/conversations/' + conversationId + '/ai-suggestions');
            const data = await response.json();
            
            const suggestionsDiv = document.getElementById('aiSuggestions');
            suggestionsDiv.innerHTML = '';
            
            if (data.suggestions && data.suggestions.length > 0) {
                suggestionsDiv.style.display = 'flex';
                data.suggestions.forEach(suggestion => {
                    const btn = document.createElement('div');
                    btn.className = 'ai-suggestion';
                    btn.textContent = suggestion;
                    btn.onclick = () => {
                        document.getElementById('messageInput').value = suggestion;
                        suggestionsDiv.style.display = 'none';
                    };
                    suggestionsDiv.appendChild(btn);
                });
            }
        }
        
        // Auto-scroll to bottom
        document.getElementById('messages').scrollTop = document.getElementById('messages').scrollHeight;
    </script>
</body>
</html>
