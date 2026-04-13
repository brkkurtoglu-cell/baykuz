// Baykuş Chat Widget
(function() {
    'use strict';
    
    const BaykuzWidget = {
        config: {
            apiKey: null,
            companyId: null,
            pusherKey: null,
            pusherCluster: 'eu',
            apiUrl: null,
            position: 'bottom-right',
            color: '#00ff9d',
            greeting: 'Merhaba! Size nasıl yardımcı olabiliriz?'
        },
        
        state: {
            isOpen: false,
            conversationId: null,
            contactId: null,
            messages: []
        },
        
        init: function(options) {
            // Merge options
            Object.assign(this.config, options);
            
            // Create widget elements
            this.createWidget();
            
            // Initialize Pusher
            this.initPusher();
            
            // Load conversation
            this.loadConversation();
        },
        
        createWidget: function() {
            const widgetHTML = `
                <div id="baykuz-widget" class="baykuz-widget baykuz-${this.config.position}">
                    <div id="baykuz-button" class="baykuz-button">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" 
                                  stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    
                    <div id="baykuz-chat" class="baykuz-chat baykuz-hidden">
                        <div class="baykuz-header">
                            <div class="baykuz-header-info">
                                <div class="baykuz-avatar">🦉</div>
                                <div>
                                    <div class="baykuz-header-title">Destek</div>
                                    <div class="baykuz-header-status">Online</div>
                                </div>
                            </div>
                            <button id="baykuz-close" class="baykuz-close-btn">×</button>
                        </div>
                        
                        <div id="baykuz-messages" class="baykuz-messages">
                            <div class="baykuz-message baykuz-message-bot">
                                <div class="baykuz-message-content">${this.config.greeting}</div>
                            </div>
                        </div>
                        
                        <div class="baykuz-input-container">
                            <input type="text" id="baykuz-input" class="baykuz-input" placeholder="Mesajınızı yazın...">
                            <button id="baykuz-send" class="baykuz-send-btn">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                    <path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            const styleHTML = `
                <style>
                    .baykuz-widget { position: fixed; z-index: 999999; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
                    .baykuz-bottom-right { bottom: 20px; right: 20px; }
                    .baykuz-bottom-left { bottom: 20px; left: 20px; }
                    .baykuz-button { width: 60px; height: 60px; border-radius: 50%; background: ${this.config.color}; 
                                     color: #000; display: flex; align-items: center; justify-content: center; 
                                     cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.3); transition: transform 0.3s; }
                    .baykuz-button:hover { transform: scale(1.1); }
                    .baykuz-chat { position: absolute; bottom: 80px; right: 0; width: 380px; height: 600px; 
                                   background: #fff; border-radius: 16px; box-shadow: 0 8px 24px rgba(0,0,0,0.3); 
                                   display: flex; flex-direction: column; overflow: hidden; }
                    .baykuz-hidden { display: none !important; }
                    .baykuz-header { background: ${this.config.color}; color: #000; padding: 16px; 
                                     display: flex; justify-content: space-between; align-items: center; }
                    .baykuz-header-info { display: flex; gap: 12px; align-items: center; }
                    .baykuz-avatar { width: 40px; height: 40px; border-radius: 50%; background: rgba(0,0,0,0.1); 
                                     display: flex; align-items: center; justify-content: center; font-size: 20px; }
                    .baykuz-header-title { font-weight: 600; font-size: 16px; }
                    .baykuz-header-status { font-size: 12px; opacity: 0.8; }
                    .baykuz-close-btn { background: transparent; border: none; font-size: 32px; cursor: pointer; 
                                        line-height: 1; padding: 0; color: #000; }
                    .baykuz-messages { flex: 1; padding: 16px; overflow-y: auto; background: #f5f5f5; }
                    .baykuz-message { margin-bottom: 12px; display: flex; }
                    .baykuz-message-bot { justify-content: flex-start; }
                    .baykuz-message-user { justify-content: flex-end; }
                    .baykuz-message-content { max-width: 70%; padding: 12px 16px; border-radius: 12px; word-wrap: break-word; }
                    .baykuz-message-bot .baykuz-message-content { background: #fff; color: #000; }
                    .baykuz-message-user .baykuz-message-content { background: ${this.config.color}; color: #000; }
                    .baykuz-input-container { display: flex; padding: 16px; background: #fff; border-top: 1px solid #e0e0e0; }
                    .baykuz-input { flex: 1; padding: 12px; border: 1px solid #e0e0e0; border-radius: 24px; 
                                    outline: none; font-size: 14px; }
                    .baykuz-send-btn { margin-left: 8px; width: 40px; height: 40px; border-radius: 50%; 
                                       background: ${this.config.color}; border: none; cursor: pointer; 
                                       display: flex; align-items: center; justify-content: center; color: #000; }
                    @media (max-width: 480px) {
                        .baykuz-chat { width: calc(100vw - 40px); height: calc(100vh - 100px); }
                    }
                </style>
            `;
            
            document.body.insertAdjacentHTML('beforeend', styleHTML + widgetHTML);
            
            // Event listeners
            document.getElementById('baykuz-button').addEventListener('click', () => this.toggle());
            document.getElementById('baykuz-close').addEventListener('click', () => this.close());
            document.getElementById('baykuz-send').addEventListener('click', () => this.sendMessage());
            document.getElementById('baykuz-input').addEventListener('keypress', (e) => {
                if (e.key === 'Enter') this.sendMessage();
            });
        },
        
        initPusher: function() {
            if (!this.config.pusherKey) return;
            
            this.pusher = new Pusher(this.config.pusherKey, {
                cluster: this.config.pusherCluster,
                encrypted: true
            });
            
            // Subscribe to conversation channel when conversation is created
        },
        
        loadConversation: function() {
            const savedContactId = localStorage.getItem('baykuz_contact_id');
            const savedConversationId = localStorage.getItem('baykuz_conversation_id');
            
            if (savedContactId && savedConversationId) {
                this.state.contactId = savedContactId;
                this.state.conversationId = savedConversationId;
                this.loadMessages();
                this.subscribeToPusher();
            }
        },
        
        loadMessages: function() {
            if (!this.state.conversationId) return;
            
            fetch(`${this.config.apiUrl}/conversations/${this.state.conversationId}/messages`, {
                headers: {
                    'X-API-Key': this.config.apiKey
                }
            })
            .then(res => res.json())
            .then(data => {
                this.state.messages = data.messages || [];
                this.renderMessages();
            })
            .catch(err => console.error('Load messages error:', err));
        },
        
        subscribeToPusher: function() {
            if (!this.pusher || !this.state.conversationId) return;
            
            const channel = this.pusher.subscribe(`conversation-${this.state.conversationId}`);
            
            channel.bind('new_message', (data) => {
                if (data.sender !== 'user') {
                    this.addMessage(data.message.content, 'bot');
                }
            });
        },
        
        sendMessage: function() {
            const input = document.getElementById('baykuz-input');
            const message = input.value.trim();
            
            if (!message) return;
            
            // Add message to UI
            this.addMessage(message, 'user');
            input.value = '';
            
            // Send to API
            const payload = {
                message: message,
                conversation_id: this.state.conversationId,
                contact_id: this.state.contactId
            };
            
            fetch(`${this.config.apiUrl}/widget/message`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-Key': this.config.apiKey
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (data.conversation_id) {
                    this.state.conversationId = data.conversation_id;
                    localStorage.setItem('baykuz_conversation_id', data.conversation_id);
                    this.subscribeToPusher();
                }
                
                if (data.contact_id) {
                    this.state.contactId = data.contact_id;
                    localStorage.setItem('baykuz_contact_id', data.contact_id);
                }
            })
            .catch(err => console.error('Send message error:', err));
        },
        
        addMessage: function(content, type) {
            const messagesContainer = document.getElementById('baykuz-messages');
            
            const messageHTML = `
                <div class="baykuz-message baykuz-message-${type}">
                    <div class="baykuz-message-content">${this.escapeHtml(content)}</div>
                </div>
            `;
            
            messagesContainer.insertAdjacentHTML('beforeend', messageHTML);
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        },
        
        renderMessages: function() {
            const messagesContainer = document.getElementById('baykuz-messages');
            messagesContainer.innerHTML = '';
            
            this.state.messages.forEach(msg => {
                const type = msg.sender_type === 'contact' ? 'user' : 'bot';
                this.addMessage(msg.content, type);
            });
        },
        
        toggle: function() {
            this.state.isOpen ? this.close() : this.open();
        },
        
        open: function() {
            document.getElementById('baykuz-chat').classList.remove('baykuz-hidden');
            this.state.isOpen = true;
        },
        
        close: function() {
            document.getElementById('baykuz-chat').classList.add('baykuz-hidden');
            this.state.isOpen = false;
        },
        
        escapeHtml: function(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    };
    
    // Expose to global
    window.BaykuzWidget = BaykuzWidget;
})();

// Auto-init from script tag attributes
document.addEventListener('DOMContentLoaded', function() {
    const script = document.querySelector('script[data-baykuz-key]');
    
    if (script) {
        window.BaykuzWidget.init({
            apiKey: script.getAttribute('data-baykuz-key'),
            apiUrl: script.getAttribute('data-baykuz-url') || 'https://api.baykuz.com',
            pusherKey: script.getAttribute('data-pusher-key'),
            position: script.getAttribute('data-position') || 'bottom-right',
            color: script.getAttribute('data-color') || '#00ff9d',
            greeting: script.getAttribute('data-greeting') || 'Merhaba! Size nasıl yardımcı olabiliriz?'
        });
    }
});
