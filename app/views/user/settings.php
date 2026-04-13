<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ayarlar - Baykuş</title>
    <link rel="stylesheet" href="/assets/css/landing.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
        .settings-tabs { display: flex; gap: 8px; margin-bottom: 24px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .settings-tab { padding: 12px 24px; cursor: pointer; border-bottom: 2px solid transparent; transition: all 0.3s; }
        .settings-tab:hover { background: rgba(255,255,255,0.02); }
        .settings-tab.active { border-bottom-color: #00ff9d; color: #00ff9d; }
        .settings-content { display: none; }
        .settings-content.active { display: block; }
        .settings-section { margin-bottom: 32px; }
        .settings-section h3 { margin-bottom: 16px; font-size: 18px; }
        .settings-row { display: flex; justify-content: space-between; align-items: center; padding: 16px; background: #1a1a2e; border-radius: 12px; margin-bottom: 12px; }
        .settings-row-info { flex: 1; }
        .settings-row-title { font-weight: 600; margin-bottom: 4px; }
        .settings-row-desc { font-size: 13px; color: #a0a0a0; }
        .toggle-switch { position: relative; width: 50px; height: 26px; background: rgba(255,255,255,0.1); border-radius: 13px; cursor: pointer; transition: background 0.3s; }
        .toggle-switch.active { background: #00ff9d; }
        .toggle-switch::after { content: ''; position: absolute; width: 20px; height: 20px; background: #fff; border-radius: 50%; top: 3px; left: 3px; transition: left 0.3s; }
        .toggle-switch.active::after { left: 27px; }
        .integration-card { background: #1a1a2e; padding: 24px; border-radius: 16px; margin-bottom: 16px; }
        .integration-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .integration-logo { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .integration-status { padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .integration-status.connected { background: rgba(0,255,157,0.1); color: #00ff9d; }
        .integration-status.disconnected { background: rgba(255,255,255,0.1); color: #a0a0a0; }
    </style>
</head>
<body class="dashboard-body">
    <?php include __DIR__ . '/../layouts/sidebar.php'; ?>
    
    <main class="main-content">
        <header class="content-header">
            <h1>Ayarlar</h1>
        </header>
        
        <!-- Tabs -->
        <div class="settings-tabs">
            <div class="settings-tab active" onclick="switchTab('general')">Genel</div>
            <div class="settings-tab" onclick="switchTab('integrations')">Entegrasyonlar</div>
            <div class="settings-tab" onclick="switchTab('notifications')">Bildirimler</div>
            <div class="settings-tab" onclick="switchTab('team')">Takım</div>
        </div>
        
        <!-- General Settings -->
        <div id="general" class="settings-content active">
            <div class="card">
                <div style="padding: 24px;">
                    <div class="settings-section">
                        <h3>Firma Bilgileri</h3>
                        <form>
                            <div style="margin-bottom: 16px;">
                                <label>Firma Adı</label>
                                <input type="text" value="<?php echo htmlspecialchars($company['name'] ?? ''); ?>" 
                                       style="width: 100%; padding: 12px; margin-top: 8px; background: #1a1a2e; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #e8e8e8;">
                            </div>
                            <div style="margin-bottom: 16px;">
                                <label>E-posta</label>
                                <input type="email" value="<?php echo htmlspecialchars($company['email'] ?? ''); ?>"
                                       style="width: 100%; padding: 12px; margin-top: 8px; background: #1a1a2e; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #e8e8e8;">
                            </div>
                            <div style="margin-bottom: 16px;">
                                <label>Telefon</label>
                                <input type="tel" value="<?php echo htmlspecialchars($company['phone'] ?? ''); ?>"
                                       style="width: 100%; padding: 12px; margin-top: 8px; background: #1a1a2e; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #e8e8e8;">
                            </div>
                            <button type="submit" class="btn-primary">Kaydet</button>
                        </form>
                    </div>
                    
                    <div class="settings-section">
                        <h3>Mesai Saatleri</h3>
                        <div class="settings-row">
                            <div class="settings-row-info">
                                <div class="settings-row-title">Otomatik Yanıt (Mesai Dışı)</div>
                                <div class="settings-row-desc">Mesai saatleri dışında otomatik yanıt gönder</div>
                            </div>
                            <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Integrations -->
        <div id="integrations" class="settings-content">
            <div class="integration-card">
                <div class="integration-header">
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <div class="integration-logo" style="background: rgba(37,211,102,0.1);">📱</div>
                        <div>
                            <h3 style="margin: 0;">WhatsApp Business</h3>
                            <p style="margin: 4px 0 0; font-size: 13px; color: #a0a0a0;">Meta Cloud API</p>
                        </div>
                    </div>
                    <span class="integration-status <?php echo $whatsappConnected ? 'connected' : 'disconnected'; ?>">
                        <?php echo $whatsappConnected ? 'Bağlı' : 'Bağlı Değil'; ?>
                    </span>
                </div>
                <?php if (!$whatsappConnected): ?>
                <button class="btn-primary" onclick="connectWhatsApp()">WhatsApp Bağla</button>
                <?php else: ?>
                <div style="padding: 12px; background: rgba(0,255,157,0.05); border-radius: 8px; margin-top: 12px;">
                    <div style="font-size: 13px; color: #a0a0a0;">Telefon: <strong style="color: #e8e8e8;"><?php echo $whatsappPhone ?? '+90 XXX XXX XX XX'; ?></strong></div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="integration-card">
                <div class="integration-header">
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <div class="integration-logo" style="background: rgba(24,119,242,0.1);">💬</div>
                        <div>
                            <h3 style="margin: 0;">Facebook Messenger</h3>
                            <p style="margin: 4px 0 0; font-size: 13px; color: #a0a0a0;">Messenger API</p>
                        </div>
                    </div>
                    <span class="integration-status disconnected">Bağlı Değil</span>
                </div>
                <button class="btn-primary">Facebook Bağla</button>
            </div>
            
            <div class="integration-card">
                <div class="integration-header">
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <div class="integration-logo" style="background: rgba(225,48,108,0.1);">📸</div>
                        <div>
                            <h3 style="margin: 0;">Instagram</h3>
                            <p style="margin: 4px 0 0; font-size: 13px; color: #a0a0a0;">Instagram Messaging API</p>
                        </div>
                    </div>
                    <span class="integration-status disconnected">Bağlı Değil</span>
                </div>
                <button class="btn-primary">Instagram Bağla</button>
            </div>
            
            <div class="integration-card">
                <div class="integration-header">
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <div class="integration-logo" style="background: rgba(29,161,242,0.1);">🐦</div>
                        <div>
                            <h3 style="margin: 0;">Twitter</h3>
                            <p style="margin: 4px 0 0; font-size: 13px; color: #a0a0a0;">Twitter DM API</p>
                        </div>
                    </div>
                    <span class="integration-status disconnected">Bağlı Değil</span>
                </div>
                <button class="btn-primary">Twitter Bağla</button>
            </div>
        </div>
        
        <!-- Notifications -->
        <div id="notifications" class="settings-content">
            <div class="card">
                <div style="padding: 24px;">
                    <div class="settings-section">
                        <h3>E-posta Bildirimleri</h3>
                        <div class="settings-row">
                            <div class="settings-row-info">
                                <div class="settings-row-title">Yeni Mesaj</div>
                                <div class="settings-row-desc">Yeni mesaj geldiğinde e-posta gönder</div>
                            </div>
                            <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
                        </div>
                        <div class="settings-row">
                            <div class="settings-row-info">
                                <div class="settings-row-title">Günlük Özet</div>
                                <div class="settings-row-desc">Günlük istatistikler raporu</div>
                            </div>
                            <div class="toggle-switch" onclick="toggleSwitch(this)"></div>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h3>Tarayıcı Bildirimleri</h3>
                        <div class="settings-row">
                            <div class="settings-row-info">
                                <div class="settings-row-title">Push Notifications</div>
                                <div class="settings-row-desc">Tarayıcı bildirimlerini etkinleştir</div>
                            </div>
                            <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Team -->
        <div id="team" class="settings-content">
            <div class="card">
                <div class="card-header">
                    <h3>Takım Üyeleri</h3>
                    <button class="btn-primary">+ Üye Ekle</button>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Üye</th>
                                <th>E-posta</th>
                                <th>Rol</th>
                                <th>Durum</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teamMembers ?? [] as $member): ?>
                            <tr>
                                <td>
                                    <div class="contact-cell">
                                        <div class="avatar-sm"><?php echo substr($member['name'], 0, 1); ?></div>
                                        <span><?php echo htmlspecialchars($member['name']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($member['email']); ?></td>
                                <td><span class="channel-badge"><?php echo ucfirst($member['role']); ?></span></td>
                                <td>
                                    <span class="status-badge <?php echo $member['is_online'] ? 'open' : 'closed'; ?>">
                                        <?php echo $member['is_online'] ? 'Online' : 'Offline'; ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn-secondary btn-sm">Düzenle</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
    
    <script>
        function switchTab(tab) {
            document.querySelectorAll('.settings-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.settings-content').forEach(c => c.classList.remove('active'));
            event.target.classList.add('active');
            document.getElementById(tab).classList.add('active');
        }
        
        function toggleSwitch(element) {
            element.classList.toggle('active');
        }
        
        function connectWhatsApp() {
            window.location.href = '/integrations/whatsapp/connect';
        }
    </script>
</body>
</html>
