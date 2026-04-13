<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raporlar - Baykuş</title>
    <link rel="stylesheet" href="/assets/css/landing.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body class="dashboard-body">
    <?php include __DIR__ . '/../layouts/sidebar.php'; ?>
    
    <main class="main-content">
        <header class="content-header">
            <h1>Raporlar & Analitik</h1>
            <div style="display: flex; gap: 12px;">
                <select style="padding: 8px 16px; background: #1a1a2e; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #e8e8e8;">
                    <option>Son 7 Gün</option>
                    <option>Son 30 Gün</option>
                    <option>Son 3 Ay</option>
                    <option>Bu Yıl</option>
                </select>
                <button class="btn-secondary">📊 Rapor İndir</button>
            </div>
        </header>
        
        <!-- KPI Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(0, 255, 157, 0.1);">💬</div>
                <div class="stat-content">
                    <div class="stat-label">Toplam Konuşma</div>
                    <div class="stat-value">1,247</div>
                    <div style="font-size: 13px; color: #00ff9d; margin-top: 4px;">↑ 12% bu hafta</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(0, 212, 255, 0.1);">📨</div>
                <div class="stat-content">
                    <div class="stat-label">Gönderilen Mesaj</div>
                    <div class="stat-value">8,432</div>
                    <div style="font-size: 13px; color: #00d4ff; margin-top: 4px;">↑ 8% bu hafta</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(255, 193, 7, 0.1);">⏱️</div>
                <div class="stat-content">
                    <div class="stat-label">Ort. Yanıt Süresi</div>
                    <div class="stat-value">2.4dk</div>
                    <div style="font-size: 13px; color: #ffc107; margin-top: 4px;">↓ 15% daha hızlı</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(156, 39, 176, 0.1);">😊</div>
                <div class="stat-content">
                    <div class="stat-label">Müşteri Memnuniyeti</div>
                    <div class="stat-value">94%</div>
                    <div style="font-size: 13px; color: #9c27b0; margin-top: 4px;">↑ 3% bu ay</div>
                </div>
            </div>
        </div>
        
        <!-- Charts Row 1 -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 24px;">
            <div class="card">
                <div class="card-header">
                    <h3>Mesaj Trafiği</h3>
                    <div style="display: flex; gap: 16px; font-size: 13px;">
                        <label><input type="radio" name="chart1" checked> Günlük</label>
                        <label><input type="radio" name="chart1"> Haftalık</label>
                        <label><input type="radio" name="chart1"> Aylık</label>
                    </div>
                </div>
                <div class="chart-container" style="height: 300px;">
                    <canvas id="trafficChart"></canvas>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>Kanal Dağılımı</h3>
                </div>
                <div class="chart-container" style="height: 300px;">
                    <canvas id="channelPieChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Charts Row 2 -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
            <div class="card">
                <div class="card-header">
                    <h3>Agent Performansı</h3>
                </div>
                <div class="chart-container" style="height: 300px;">
                    <canvas id="agentChart"></canvas>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>Yanıt Süreleri</h3>
                </div>
                <div class="chart-container" style="height: 300px;">
                    <canvas id="responseTimeChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Peak Hours -->
        <div class="card">
            <div class="card-header">
                <h3>Yoğun Saatler</h3>
            </div>
            <div style="padding: 24px;">
                <div style="display: grid; grid-template-columns: repeat(24, 1fr); gap: 4px;">
                    <?php for ($i = 0; $i < 24; $i++): 
                        $height = rand(20, 100);
                        $color = $height > 70 ? '#00ff9d' : ($height > 40 ? '#00d4ff' : 'rgba(255,255,255,0.2)');
                    ?>
                    <div style="text-align: center;">
                        <div style="height: 100px; display: flex; align-items: flex-end;">
                            <div style="width: 100%; height: <?php echo $height; ?>%; background: <?php echo $color; ?>; border-radius: 4px 4px 0 0;"></div>
                        </div>
                        <div style="font-size: 11px; margin-top: 4px; color: #a0a0a0;"><?php echo sprintf('%02d', $i); ?></div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        // Traffic Chart
        new Chart(document.getElementById('trafficChart'), {
            type: 'line',
            data: {
                labels: ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'],
                datasets: [{
                    label: 'Gelen',
                    data: [65, 78, 90, 81, 95, 45, 38],
                    borderColor: '#00ff9d',
                    backgroundColor: 'rgba(0, 255, 157, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Giden',
                    data: [45, 58, 70, 61, 75, 35, 28],
                    borderColor: '#00d4ff',
                    backgroundColor: 'rgba(0, 212, 255, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: '#e8e8e8' } }
                },
                scales: {
                    x: { ticks: { color: '#a0a0a0' }, grid: { color: 'rgba(255,255,255,0.05)' } },
                    y: { ticks: { color: '#a0a0a0' }, grid: { color: 'rgba(255,255,255,0.05)' } }
                }
            }
        });
        
        // Channel Pie Chart
        new Chart(document.getElementById('channelPieChart'), {
            type: 'doughnut',
            data: {
                labels: ['WhatsApp', 'Facebook', 'Instagram', 'Twitter'],
                datasets: [{
                    data: [45, 25, 20, 10],
                    backgroundColor: ['rgba(37,211,102,0.8)', 'rgba(24,119,242,0.8)', 'rgba(225,48,108,0.8)', 'rgba(29,161,242,0.8)']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { color: '#e8e8e8' } } }
            }
        });
        
        // Agent Performance
        new Chart(document.getElementById('agentChart'), {
            type: 'bar',
            data: {
                labels: ['Ahmet', 'Ayşe', 'Mehmet', 'Fatma', 'Ali'],
                datasets: [{
                    label: 'Çözülen',
                    data: [85, 92, 78, 95, 88],
                    backgroundColor: 'rgba(0, 255, 157, 0.8)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { labels: { color: '#e8e8e8' } } },
                scales: {
                    x: { ticks: { color: '#a0a0a0' }, grid: { display: false } },
                    y: { ticks: { color: '#a0a0a0' }, grid: { color: 'rgba(255,255,255,0.05)' } }
                }
            }
        });
        
        // Response Time
        new Chart(document.getElementById('responseTimeChart'), {
            type: 'line',
            data: {
                labels: ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00'],
                datasets: [{
                    label: 'Ortalama (dk)',
                    data: [3.2, 4.1, 2.8, 1.9, 2.2, 2.7],
                    borderColor: '#ffc107',
                    backgroundColor: 'rgba(255, 193, 7, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { labels: { color: '#e8e8e8' } } },
                scales: {
                    x: { ticks: { color: '#a0a0a0' }, grid: { color: 'rgba(255,255,255,0.05)' } },
                    y: { ticks: { color: '#a0a0a0' }, grid: { color: 'rgba(255,255,255,0.05)' } }
                }
            }
        });
    </script>
</body>
</html>
