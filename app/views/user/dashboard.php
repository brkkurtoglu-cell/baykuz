<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Baykuş</title>
    <link rel="stylesheet" href="/assets/css/landing.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body class="dashboard-body">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="/uploads/baykuz-logo-light.png" alt="Baykuş" height="40">
        </div>
        
        <nav class="sidebar-nav">
            <a href="/dashboard.php" class="nav-item active">
                <span class="icon">📊</span>
                <span>Dashboard</span>
            </a>
            <a href="/conversations.php" class="nav-item">
                <span class="icon">💬</span>
                <span>Konuşmalar</span>
                <span class="badge"><?php echo $stats['open_conversations'] ?? 0; ?></span>
            </a>
            <a href="/contacts.php" class="nav-item">
                <span class="icon">👥</span>
                <span>Kişiler</span>
            </a>
            <a href="/templates.php" class="nav-item">
                <span class="icon">📝</span>
                <span>Şablonlar</span>
            </a>
            <a href="/agents.php" class="nav-item">
                <span class="icon">🎧</span>
                <span>Agent'lar</span>
            </a>
            <a href="/reports.php" class="nav-item">
                <span class="icon">📈</span>
                <span>Raporlar</span>
            </a>
            <a href="/settings.php" class="nav-item">
                <span class="icon">⚙️</span>
                <span>Ayarlar</span>
            </a>
        </nav>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="avatar"><?php echo substr(currentUser()['name'], 0, 1); ?></div>
                <div>
                    <div class="name"><?php echo htmlspecialchars(currentUser()['name']); ?></div>
                    <div class="role"><?php echo ucfirst(currentUser()['role']); ?></div>
                </div>
            </div>
            <a href="/logout.php" class="btn-secondary btn-sm">Çıkış</a>
        </div>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <header class="content-header">
            <h1>Dashboard</h1>
            <div class="header-actions">
                <span class="status-indicator online">Online</span>
            </div>
        </header>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(0, 255, 157, 0.1);">💬</div>
                <div class="stat-content">
                    <div class="stat-label">Açık Konuşmalar</div>
                    <div class="stat-value"><?php echo $stats['open_conversations'] ?? 0; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(0, 212, 255, 0.1);">👥</div>
                <div class="stat-content">
                    <div class="stat-label">Toplam Kişi</div>
                    <div class="stat-value"><?php echo $stats['total_contacts'] ?? 0; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(255, 193, 7, 0.1);">🎧</div>
                <div class="stat-content">
                    <div class="stat-label">Online Agent</div>
                    <div class="stat-value"><?php echo $stats['online_agents'] ?? 0; ?>/<?php echo $stats['total_agents'] ?? 0; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(156, 39, 176, 0.1);">📨</div>
                <div class="stat-content">
                    <div class="stat-label">Bugünkü Mesajlar</div>
                    <div class="stat-value"><?php echo $stats['messages_today'] ?? 0; ?></div>
                </div>
            </div>
        </div>
        
        <!-- Recent Conversations -->
        <div class="card">
            <div class="card-header">
                <h3>Son Konuşmalar</h3>
                <a href="/conversations.php" class="btn-secondary btn-sm">Tümünü Gör</a>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kişi</th>
                            <th>Kanal</th>
                            <th>Son Mesaj</th>
                            <th>Agent</th>
                            <th>Durum</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentConversations ?? [] as $conv): ?>
                        <tr onclick="window.location='/conversation.php?id=<?php echo $conv['id']; ?>'" style="cursor:pointer;">
                            <td>
                                <div class="contact-cell">
                                    <div class="avatar-sm"><?php echo substr($conv['contact_name'] ?? 'U', 0, 1); ?></div>
                                    <span><?php echo htmlspecialchars($conv['contact_name'] ?? 'Unknown'); ?></span>
                                </div>
                            </td>
                            <td><span class="channel-badge <?php echo $conv['channel']; ?>"><?php echo strtoupper($conv['channel']); ?></span></td>
                            <td class="text-muted"><?php echo truncate($conv['last_message'] ?? '', 50); ?></td>
                            <td><?php echo htmlspecialchars($conv['agent_name'] ?? '-'); ?></td>
                            <td><span class="status-badge <?php echo $conv['status']; ?>"><?php echo ucfirst($conv['status']); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Channel Stats -->
        <div class="card">
            <div class="card-header">
                <h3>Kanal Dağılımı</h3>
            </div>
            <div class="chart-container">
                <canvas id="channelChart"></canvas>
            </div>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="/assets/js/dashboard.js"></script>
</body>
</html>
