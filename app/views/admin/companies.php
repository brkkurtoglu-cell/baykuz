<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Firmalar - Baykuş Admin</title>
    <link rel="stylesheet" href="/assets/css/landing.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body class="dashboard-body">
    <?php include __DIR__ . '/../layouts/sidebar.php'; ?>
    
    <main class="main-content">
        <header class="content-header">
            <h1>Firmalar</h1>
            <button class="btn-primary" onclick="showAddCompanyModal()">+ Yeni Firma</button>
        </header>
        
        <div class="card">
            <div class="card-header">
                <h3>Tüm Firmalar</h3>
                <input type="search" placeholder="Firma ara..." style="padding: 8px 16px; background: #1a1a2e; border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; color: #e8e8e8;">
            </div>
            
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Firma</th>
                            <th>E-posta</th>
                            <th>Plan</th>
                            <th>Durum</th>
                            <th>Kayıt Tarihi</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($companies ?? [] as $company): ?>
                        <tr>
                            <td>
                                <div class="contact-cell">
                                    <div class="avatar-sm"><?php echo substr($company['name'], 0, 1); ?></div>
                                    <div>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($company['name']); ?></div>
                                        <div style="font-size: 12px; color: #a0a0a0;"><?php echo $company['slug']; ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($company['email']); ?></td>
                            <td>
                                <span class="channel-badge whatsapp">
                                    <?php 
                                    echo $company['plan'] === 'yavru_baykus' ? '🐣 Yavru' : 
                                         ($company['plan'] === 'kanatlanmis' ? '🦅 Kanatlanmış' : '🦉 Ulu'); 
                                    ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $company['is_active'] ? 'open' : 'closed'; ?>">
                                    <?php echo $company['is_active'] ? 'Aktif' : 'Pasif'; ?>
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y', strtotime($company['created_at'])); ?></td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn-secondary btn-sm" onclick="editCompany(<?php echo $company['id']; ?>)">Düzenle</button>
                                    <button class="btn-secondary btn-sm" onclick="viewDetails(<?php echo $company['id']; ?>)">Detay</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid" style="margin-top: 32px;">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(0, 255, 157, 0.1);">🏢</div>
                <div class="stat-content">
                    <div class="stat-label">Toplam Firma</div>
                    <div class="stat-value"><?php echo count($companies ?? []); ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(0, 212, 255, 0.1);">✅</div>
                <div class="stat-content">
                    <div class="stat-label">Aktif Firmalar</div>
                    <div class="stat-value"><?php echo count(array_filter($companies ?? [], fn($c) => $c['is_active'])); ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(255, 193, 7, 0.1);">🆕</div>
                <div class="stat-content">
                    <div class="stat-label">Bu Ay Yeni</div>
                    <div class="stat-value"><?php echo count(array_filter($companies ?? [], fn($c) => strtotime($c['created_at']) > strtotime('-30 days'))); ?></div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Modal -->
    <div id="companyModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); z-index: 9999; align-items: center; justify-content: center;">
        <div class="card" style="max-width: 600px; width: 90%; margin: 0;">
            <div class="card-header">
                <h3>Yeni Firma</h3>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #e8e8e8;">×</button>
            </div>
            <div style="padding: 24px;">
                <form id="companyForm">
                    <div style="margin-bottom: 16px;">
                        <label>Firma Adı</label>
                        <input type="text" name="name" required style="width: 100%; padding: 12px; margin-top: 8px; background: #1a1a2e; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #e8e8e8;">
                    </div>
                    <div style="margin-bottom: 16px;">
                        <label>E-posta</label>
                        <input type="email" name="email" required style="width: 100%; padding: 12px; margin-top: 8px; background: #1a1a2e; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #e8e8e8;">
                    </div>
                    <div style="margin-bottom: 16px;">
                        <label>Plan</label>
                        <select name="plan" style="width: 100%; padding: 12px; margin-top: 8px; background: #1a1a2e; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #e8e8e8;">
                            <option value="yavru_baykus">🐣 Yavru Baykuş - ₺299/ay</option>
                            <option value="kanatlanmis">🦅 Kanatlanmış - ₺799/ay</option>
                            <option value="ulu_baykus">🦉 Ulu Baykuş - ₺1,999/ay</option>
                        </select>
                    </div>
                    <div style="display: flex; gap: 12px; justify-content: flex-end;">
                        <button type="button" class="btn-secondary" onclick="closeModal()">İptal</button>
                        <button type="submit" class="btn-primary">Kaydet</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function showAddCompanyModal() {
            document.getElementById('companyModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('companyModal').style.display = 'none';
        }
        
        document.getElementById('companyForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData);
            
            const response = await fetch('/api/v1/companies', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            
            if (response.ok) {
                alert('Firma oluşturuldu!');
                window.location.reload();
            }
        });
    </script>
</body>
</html>
