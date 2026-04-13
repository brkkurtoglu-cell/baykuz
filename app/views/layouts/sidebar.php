<aside class="sidebar">
    <div class="sidebar-header">
        <img src="/uploads/baykuz-logo-light.png" alt="Baykuş" height="40">
    </div>
    
    <nav class="sidebar-nav">
        <a href="/dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
            <span class="icon">📊</span>
            <span>Dashboard</span>
        </a>
        
        <a href="/conversations.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'conversations.php' ? 'active' : ''; ?>">
            <span class="icon">💬</span>
            <span>Konuşmalar</span>
            <?php if (($unreadCount ?? 0) > 0): ?>
            <span class="badge"><?php echo $unreadCount; ?></span>
            <?php endif; ?>
        </a>
        
        <a href="/contacts.php" class="nav-item">
            <span class="icon">👥</span>
            <span>Kişiler</span>
        </a>
        
        <a href="/templates.php" class="nav-item">
            <span class="icon">📝</span>
            <span>Şablonlar</span>
        </a>
        
        <?php if (in_array(currentUser()['role'] ?? '', ['admin', 'super_admin'])): ?>
        <a href="/agents.php" class="nav-item">
            <span class="icon">🎧</span>
            <span>Agent'lar</span>
        </a>
        <?php endif; ?>
        
        <a href="/chatbot.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'chatbot.php' ? 'active' : ''; ?>">
            <span class="icon">🤖</span>
            <span>Chatbot</span>
        </a>
        
        <a href="/reports.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>">
            <span class="icon">📈</span>
            <span>Raporlar</span>
        </a>
        
        <?php if (currentUser()['role'] === 'super_admin'): ?>
        <div style="margin: 16px 0; border-top: 1px solid rgba(255,255,255,0.05);"></div>
        
        <a href="/admin/companies.php" class="nav-item">
            <span class="icon">🏢</span>
            <span>Firmalar</span>
        </a>
        <?php endif; ?>
        
        <div style="margin: 16px 0; border-top: 1px solid rgba(255,255,255,0.05);"></div>
        
        <a href="/settings.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>">
            <span class="icon">⚙️</span>
            <span>Ayarlar</span>
        </a>
    </nav>
    
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="avatar"><?php echo substr(currentUser()['name'] ?? 'U', 0, 1); ?></div>
            <div>
                <div class="name"><?php echo htmlspecialchars(currentUser()['name'] ?? 'User'); ?></div>
                <div class="role"><?php echo ucfirst(currentUser()['role'] ?? 'user'); ?></div>
            </div>
        </div>
        <a href="/logout.php" class="btn-secondary btn-sm">Çıkış</a>
    </div>
</aside>
