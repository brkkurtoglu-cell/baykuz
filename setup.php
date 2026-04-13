<?php
/**
 * Baykuş SaaS Platform - Kurulum Sihirbazı
 * 
 * Bu dosyayı tarayıcınızda açarak otomatik kurulumu başlatın.
 * Örnek: https://baykuz.com/setup.php
 */

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if already installed
if (file_exists(__DIR__ . '/.env') && isset($_GET['force']) === false) {
    die('Sistem zaten kurulu! Yeniden kurmak için ?force=1 parametresini ekleyin.');
}

$step = $_GET['step'] ?? 1;
$errors = [];
$success = [];

/**
 * Step 1: Requirements Check
 */
if ($step == 1) {
    ?>
    <!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Baykuş Kurulum - Sistem Gereksinimleri</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Inter', sans-serif; background: #0f0f1e; color: #e8e8e8; }
            .container { max-width: 800px; margin: 50px auto; padding: 0 20px; }
            .card { background: #1a1a2e; border: 1px solid rgba(0, 255, 157, 0.1); border-radius: 16px; padding: 2rem; margin-bottom: 2rem; }
            .logo { text-align: center; margin-bottom: 2rem; font-size: 3rem; }
            h1 { color: #00ff9d; margin-bottom: 1rem; }
            h2 { margin-bottom: 1rem; }
            .req-item { display: flex; justify-content: space-between; padding: 1rem; border-bottom: 1px solid rgba(0, 255, 157, 0.1); }
            .req-item:last-child { border-bottom: none; }
            .status { font-weight: 600; }
            .status.ok { color: #00ff9d; }
            .status.error { color: #ff3860; }
            .btn { background: linear-gradient(135deg, #00ff9d 0%, #00d4ff 100%); color: #000; padding: 1rem 2rem; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; }
            .btn:hover { opacity: 0.9; }
            .progress { display: flex; gap: 1rem; margin-bottom: 2rem; }
            .progress-step { flex: 1; height: 4px; background: rgba(0, 255, 157, 0.1); border-radius: 2px; }
            .progress-step.active { background: #00ff9d; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="logo">🦉</div>
            <h1 style="text-align: center;">Baykuş SaaS Platform Kurulumu</h1>
            
            <div class="progress">
                <div class="progress-step active"></div>
                <div class="progress-step"></div>
                <div class="progress-step"></div>
                <div class="progress-step"></div>
            </div>
            
            <div class="card">
                <h2>Adım 1: Sistem Gereksinimleri</h2>
                
                <?php
                $requirements = [
                    'PHP Versiyonu (>= 8.1)' => version_compare(PHP_VERSION, '8.1.0', '>='),
                    'PDO Extension' => extension_loaded('pdo'),
                    'PDO MySQL' => extension_loaded('pdo_mysql'),
                    'JSON Extension' => extension_loaded('json'),
                    'cURL Extension' => extension_loaded('curl'),
                    'MBString Extension' => extension_loaded('mbstring'),
                    'OpenSSL Extension' => extension_loaded('openssl'),
                    'Yazma İzni (Root)' => is_writable(__DIR__),
                ];
                
                $allOk = true;
                foreach ($requirements as $req => $status) {
                    echo '<div class="req-item">';
                    echo '<span>' . $req . '</span>';
                    echo '<span class="status ' . ($status ? 'ok' : 'error') . '">';
                    echo $status ? '✓ Tamam' : '✗ Eksik';
                    echo '</span>';
                    echo '</div>';
                    
                    if (!$status) $allOk = false;
                }
                ?>
            </div>
            
            <?php if ($allOk): ?>
                <div style="text-align: center;">
                    <a href="?step=2" class="btn">Devam Et →</a>
                </div>
            <?php else: ?>
                <div class="card" style="background: rgba(255, 56, 96, 0.1); border-color: #ff3860;">
                    <p><strong>⚠️ Uyarı:</strong> Bazı gereksinimler karşılanmıyor. Lütfen eksik extension'ları yükleyin ve sayfayı yenileyin.</p>
                </div>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
    exit;
}

/**
 * Step 2: Database Configuration
 */
if ($step == 2) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Test database connection
        try {
            $dsn = sprintf(
                "mysql:host=%s;port=%s;charset=utf8mb4",
                $_POST['db_host'],
                $_POST['db_port']
            );
            
            $pdo = new PDO($dsn, $_POST['db_username'], $_POST['db_password']);
            
            // Create database if not exists
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$_POST['db_database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            // Save to session for next step
            session_start();
            $_SESSION['db_config'] = $_POST;
            
            header('Location: ?step=3');
            exit;
            
        } catch (PDOException $e) {
            $errors[] = 'Veritabanı bağlantısı başarısız: ' . $e->getMessage();
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Baykuş Kurulum - Veritabanı</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Inter', sans-serif; background: #0f0f1e; color: #e8e8e8; }
            .container { max-width: 800px; margin: 50px auto; padding: 0 20px; }
            .card { background: #1a1a2e; border: 1px solid rgba(0, 255, 157, 0.1); border-radius: 16px; padding: 2rem; margin-bottom: 2rem; }
            .logo { text-align: center; margin-bottom: 2rem; font-size: 3rem; }
            h1 { color: #00ff9d; margin-bottom: 1rem; }
            h2 { margin-bottom: 1rem; }
            .form-group { margin-bottom: 1.5rem; }
            label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
            input { width: 100%; padding: 0.75rem; background: #0f0f1e; border: 1px solid rgba(0, 255, 157, 0.2); border-radius: 8px; color: #e8e8e8; }
            input:focus { outline: none; border-color: #00ff9d; }
            .btn { background: linear-gradient(135deg, #00ff9d 0%, #00d4ff 100%); color: #000; padding: 1rem 2rem; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; width: 100%; }
            .error { background: rgba(255, 56, 96, 0.1); border: 1px solid #ff3860; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
            .progress { display: flex; gap: 1rem; margin-bottom: 2rem; }
            .progress-step { flex: 1; height: 4px; background: rgba(0, 255, 157, 0.1); border-radius: 2px; }
            .progress-step.active { background: #00ff9d; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="logo">🦉</div>
            <h1 style="text-align: center;">Baykuş SaaS Platform Kurulumu</h1>
            
            <div class="progress">
                <div class="progress-step active"></div>
                <div class="progress-step active"></div>
                <div class="progress-step"></div>
                <div class="progress-step"></div>
            </div>
            
            <div class="card">
                <h2>Adım 2: Veritabanı Yapılandırması</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="error">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Veritabanı Sunucusu</label>
                        <input type="text" name="db_host" value="localhost" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Port</label>
                        <input type="text" name="db_port" value="3306" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Veritabanı Adı</label>
                        <input type="text" name="db_database" placeholder="baykuz_db" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Kullanıcı Adı</label>
                        <input type="text" name="db_username" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Şifre</label>
                        <input type="password" name="db_password">
                    </div>
                    
                    <button type="submit" class="btn">Veritabanını Test Et ve Devam Et →</button>
                </form>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

/**
 * Step 3: Import Database Schema
 */
if ($step == 3) {
    session_start();
    
    if (!isset($_SESSION['db_config'])) {
        header('Location: ?step=2');
        exit;
    }
    
    $config = $_SESSION['db_config'];
    
    try {
        $dsn = sprintf(
            "mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4",
            $config['db_host'],
            $config['db_port'],
            $config['db_database']
        );
        
        $pdo = new PDO($dsn, $config['db_username'], $config['db_password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Import schema
        $schema = file_get_contents(__DIR__ . '/database/schema.sql');
        $pdo->exec($schema);
        
        $success[] = 'Veritabanı tabloları başarıyla oluşturuldu!';
        
    } catch (PDOException $e) {
        $errors[] = 'Veritabanı kurulumu başarısız: ' . $e->getMessage();
    }
    
    if (empty($errors)) {
        header('Location: ?step=4');
        exit;
    }
}

/**
 * Step 4: Environment Configuration & Admin User
 */
if ($step == 4) {
    session_start();
    
    if (!isset($_SESSION['db_config'])) {
        header('Location: ?step=2');
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $config = $_SESSION['db_config'];
        
        // Generate keys
        $jwtSecret = bin2hex(random_bytes(32));
        $encryptionKey = bin2hex(random_bytes(32));
        
        // Create .env file
        $envContent = "# Baykuş SaaS Platform - Environment Configuration\n\n";
        $envContent .= "APP_NAME=\"Baykuş\"\n";
        $envContent .= "APP_ENV=production\n";
        $envContent .= "APP_DEBUG=false\n";
        $envContent .= "APP_URL=" . $_POST['app_url'] . "\n";
        $envContent .= "APP_TIMEZONE=Europe/Istanbul\n\n";
        
        $envContent .= "# Database\n";
        $envContent .= "DB_HOST=" . $config['db_host'] . "\n";
        $envContent .= "DB_PORT=" . $config['db_port'] . "\n";
        $envContent .= "DB_DATABASE=" . $config['db_database'] . "\n";
        $envContent .= "DB_USERNAME=" . $config['db_username'] . "\n";
        $envContent .= "DB_PASSWORD=" . $config['db_password'] . "\n\n";
        
        $envContent .= "# Security\n";
        $envContent .= "JWT_SECRET=" . $jwtSecret . "\n";
        $envContent .= "ENCRYPTION_KEY=" . $encryptionKey . "\n\n";
        
        $envContent .= "# Pusher (Daha sonra yapılandırın)\n";
        $envContent .= "PUSHER_APP_ID=\n";
        $envContent .= "PUSHER_KEY=\n";
        $envContent .= "PUSHER_SECRET=\n";
        $envContent .= "PUSHER_CLUSTER=eu\n\n";
        
        $envContent .= "# AI Services (Daha sonra yapılandırın)\n";
        $envContent .= "GEMINI_API_KEY=\n";
        $envContent .= "GROQ_API_KEY=\n\n";
        
        $envContent .= "# Moka Payment (Daha sonra yapılandırın)\n";
        $envContent .= "MOKA_DEALER_CODE=\n";
        $envContent .= "MOKA_USERNAME=\n";
        $envContent .= "MOKA_PASSWORD=\n";
        
        file_put_contents(__DIR__ . '/.env', $envContent);
        
        // Create super admin user
        try {
            $dsn = sprintf(
                "mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4",
                $config['db_host'],
                $config['db_port'],
                $config['db_database']
            );
            
            $pdo = new PDO($dsn, $config['db_username'], $config['db_password']);
            
            $hashedPassword = password_hash($_POST['admin_password'], PASSWORD_BCRYPT);
            
            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password, role, is_active, email_verified_at, created_at) 
                 VALUES (?, ?, ?, 'super_admin', 1, NOW(), NOW())"
            );
            
            $stmt->execute([
                $_POST['admin_name'],
                $_POST['admin_email'],
                $hashedPassword
            ]);
            
            $success[] = 'Kurulum başarıyla tamamlandı!';
            
            // Clear session
            session_destroy();
            
            // Redirect to login
            header('Location: /login.php');
            exit;
            
        } catch (PDOException $e) {
            $errors[] = 'Admin kullanıcı oluşturulamadı: ' . $e->getMessage();
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Baykuş Kurulum - Tamamlanıyor</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Inter', sans-serif; background: #0f0f1e; color: #e8e8e8; }
            .container { max-width: 800px; margin: 50px auto; padding: 0 20px; }
            .card { background: #1a1a2e; border: 1px solid rgba(0, 255, 157, 0.1); border-radius: 16px; padding: 2rem; margin-bottom: 2rem; }
            .logo { text-align: center; margin-bottom: 2rem; font-size: 3rem; }
            h1 { color: #00ff9d; margin-bottom: 1rem; }
            h2 { margin-bottom: 1rem; }
            .form-group { margin-bottom: 1.5rem; }
            label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
            input { width: 100%; padding: 0.75rem; background: #0f0f1e; border: 1px solid rgba(0, 255, 157, 0.2); border-radius: 8px; color: #e8e8e8; }
            input:focus { outline: none; border-color: #00ff9d; }
            .btn { background: linear-gradient(135deg, #00ff9d 0%, #00d4ff 100%); color: #000; padding: 1rem 2rem; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; width: 100%; }
            .error { background: rgba(255, 56, 96, 0.1); border: 1px solid #ff3860; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
            .progress { display: flex; gap: 1rem; margin-bottom: 2rem; }
            .progress-step { flex: 1; height: 4px; background: rgba(0, 255, 157, 0.1); border-radius: 2px; }
            .progress-step.active { background: #00ff9d; }
            .info { background: rgba(0, 255, 157, 0.1); padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="logo">🦉</div>
            <h1 style="text-align: center;">Baykuş SaaS Platform Kurulumu</h1>
            
            <div class="progress">
                <div class="progress-step active"></div>
                <div class="progress-step active"></div>
                <div class="progress-step active"></div>
                <div class="progress-step active"></div>
            </div>
            
            <div class="card">
                <h2>Adım 4: Son Yapılandırma</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="error">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Uygulama URL'i</label>
                        <input type="url" name="app_url" value="<?php echo 'https://' . $_SERVER['HTTP_HOST']; ?>" required>
                    </div>
                    
                    <hr style="margin: 2rem 0; border: 1px solid rgba(0, 255, 157, 0.1);">
                    
                    <h3 style="margin-bottom: 1rem;">Super Admin Kullanıcısı</h3>
                    
                    <div class="form-group">
                        <label>Ad Soyad</label>
                        <input type="text" name="admin_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>E-posta</label>
                        <input type="email" name="admin_email" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Şifre</label>
                        <input type="password" name="admin_password" required minlength="8">
                    </div>
                    
                    <button type="submit" class="btn">Kurulumu Tamamla 🎉</button>
                </form>
            </div>
            
            <div class="info">
                <p><strong>ℹ️ Bilgi:</strong> Kurulum tamamlandıktan sonra Pusher, AI ve ödeme ayarlarınızı admin panelinden yapabilirsiniz.</p>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
