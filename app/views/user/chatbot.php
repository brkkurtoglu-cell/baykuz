<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot Builder - Baykuş</title>
    <link rel="stylesheet" href="/assets/css/landing.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
        .builder-container { display: flex; height: calc(100vh - 120px); gap: 24px; }
        .builder-sidebar { width: 280px; background: #1a1a2e; border-radius: 16px; padding: 20px; }
        .builder-canvas { flex: 1; background: #1a1a2e; border-radius: 16px; padding: 24px; position: relative; overflow: auto; }
        .flow-node { background: #0f0f1e; border: 2px solid rgba(0,255,157,0.3); border-radius: 12px; padding: 16px; margin-bottom: 16px; cursor: move; }
        .flow-node-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .flow-node-type { font-size: 12px; color: #00ff9d; font-weight: 600; text-transform: uppercase; }
        .flow-node-actions { display: flex; gap: 8px; }
        .flow-node-action { background: rgba(255,255,255,0.05); border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px; }
        .add-node-btn { width: 100%; padding: 12px; background: rgba(0,255,157,0.1); border: 2px dashed rgba(0,255,157,0.3); border-radius: 8px; color: #00ff9d; cursor: pointer; margin-bottom: 12px; }
        .add-node-btn:hover { background: rgba(0,255,157,0.2); }
        .node-types { display: grid; gap: 8px; }
        .node-type-btn { padding: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; cursor: pointer; text-align: left; transition: all 0.2s; }
        .node-type-btn:hover { background: rgba(0,255,157,0.1); border-color: #00ff9d; }
        .node-type-icon { font-size: 20px; margin-bottom: 4px; }
        .node-type-name { font-size: 14px; font-weight: 600; }
        .node-type-desc { font-size: 11px; color: #a0a0a0; margin-top: 2px; }
    </style>
</head>
<body class="dashboard-body">
    <?php include __DIR__ . '/../layouts/sidebar.php'; ?>
    
    <main class="main-content">
        <header class="content-header">
            <h1>Chatbot Builder</h1>
            <div style="display: flex; gap: 12px;">
                <button class="btn-secondary">Önizle</button>
                <button class="btn-primary">Kaydet & Yayınla</button>
            </div>
        </header>
        
        <div class="builder-container">
            <!-- Sidebar -->
            <div class="builder-sidebar">
                <h3 style="margin-bottom: 16px;">Akış Elemanları</h3>
                
                <div class="node-types">
                    <div class="node-type-btn" onclick="addNode('welcome')">
                        <div class="node-type-icon">👋</div>
                        <div class="node-type-name">Karşılama</div>
                        <div class="node-type-desc">İlk mesaj</div>
                    </div>
                    
                    <div class="node-type-btn" onclick="addNode('message')">
                        <div class="node-type-icon">💬</div>
                        <div class="node-type-name">Mesaj Gönder</div>
                        <div class="node-type-desc">Otomatik mesaj</div>
                    </div>
                    
                    <div class="node-type-btn" onclick="addNode('question')">
                        <div class="node-type-icon">❓</div>
                        <div class="node-type-name">Soru Sor</div>
                        <div class="node-type-desc">Kullanıcıdan input al</div>
                    </div>
                    
                    <div class="node-type-btn" onclick="addNode('condition')">
                        <div class="node-type-icon">🔀</div>
                        <div class="node-type-name">Koşul</div>
                        <div class="node-type-desc">If/else dallanma</div>
                    </div>
                    
                    <div class="node-type-btn" onclick="addNode('ai')">
                        <div class="node-type-icon">🤖</div>
                        <div class="node-type-name">AI Yanıt</div>
                        <div class="node-type-desc">Akıllı yanıt ver</div>
                    </div>
                    
                    <div class="node-type-btn" onclick="addNode('handoff')">
                        <div class="node-type-icon">👤</div>
                        <div class="node-type-name">Agenta Aktar</div>
                        <div class="node-type-desc">İnsan desteğine yönlendir</div>
                    </div>
                </div>
                
                <div style="margin-top: 24px; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.05);">
                    <h4 style="font-size: 14px; margin-bottom: 12px;">Ayarlar</h4>
                    <div style="font-size: 13px; color: #a0a0a0; margin-bottom: 8px;">Tetikleyici Kelimeler</div>
                    <input type="text" placeholder="ör: yardım, destek" 
                           style="width: 100%; padding: 8px; background: #0f0f1e; border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: #e8e8e8; font-size: 13px;">
                </div>
            </div>
            
            <!-- Canvas -->
            <div class="builder-canvas" id="flowCanvas">
                <div class="flow-node">
                    <div class="flow-node-header">
                        <span class="flow-node-type">BAŞLANGIÇ</span>
                        <div class="flow-node-actions">
                            <button class="flow-node-action">⚙️</button>
                        </div>
                    </div>
                    <div>
                        <strong>Chatbot Başladı</strong>
                        <p style="font-size: 13px; color: #a0a0a0; margin: 8px 0 0;">Kullanıcı mesaj gönderdiğinde bu akış başlar</p>
                    </div>
                </div>
                
                <button class="add-node-btn" onclick="showNodeMenu()">
                    + Yeni Adım Ekle
                </button>
                
                <div style="text-align: center; padding: 40px; color: #a0a0a0;">
                    <div style="font-size: 48px; margin-bottom: 16px;">🤖</div>
                    <div>Sol menüden bir eleman sürükleyin</div>
                    <div style="font-size: 13px; margin-top: 8px;">veya "Yeni Adım Ekle" butonuna tıklayın</div>
                </div>
            </div>
        </div>
    </main>
    
    <script>
        let flowNodes = [];
        
        function addNode(type) {
            const nodeTemplates = {
                welcome: {
                    type: 'Karşılama',
                    icon: '👋',
                    content: 'Merhaba! Size nasıl yardımcı olabilirim?'
                },
                message: {
                    type: 'Mesaj',
                    icon: '💬',
                    content: 'Mesaj içeriğinizi yazın...'
                },
                question: {
                    type: 'Soru',
                    icon: '❓',
                    content: 'Sorunuzu yazın...'
                },
                ai: {
                    type: 'AI Yanıt',
                    icon: '🤖',
                    content: 'AI otomatik yanıt oluşturacak'
                },
                handoff: {
                    type: 'Agent Aktarımı',
                    icon: '👤',
                    content: 'Bir agent bu konuşmayı devralacak'
                }
            };
            
            const template = nodeTemplates[type];
            if (!template) return;
            
            const nodeHTML = `
                <div class="flow-node">
                    <div class="flow-node-header">
                        <span class="flow-node-type">${template.icon} ${template.type}</span>
                        <div class="flow-node-actions">
                            <button class="flow-node-action" onclick="editNode(this)">✏️</button>
                            <button class="flow-node-action" onclick="deleteNode(this)">🗑️</button>
                        </div>
                    </div>
                    <div>
                        <textarea style="width: 100%; min-height: 60px; padding: 8px; background: #0f0f1e; border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: #e8e8e8; resize: vertical;">${template.content}</textarea>
                    </div>
                </div>
            `;
            
            const addButton = document.querySelector('.add-node-btn');
            addButton.insertAdjacentHTML('beforebegin', nodeHTML);
        }
        
        function deleteNode(btn) {
            if (confirm('Bu adımı silmek istediğinizden emin misiniz?')) {
                btn.closest('.flow-node').remove();
            }
        }
        
        function editNode(btn) {
            const node = btn.closest('.flow-node');
            const textarea = node.querySelector('textarea');
            textarea.focus();
        }
        
        function showNodeMenu() {
            alert('Sol menüden bir eleman seçin');
        }
    </script>
</body>
</html>
