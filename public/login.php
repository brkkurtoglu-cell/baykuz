<?php
require_once __DIR__ . '/../vendor/autoload.php';
loadEnv();

if (isAuthenticated()) {
    redirect('/dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - Baykuş</title>
    <link rel="stylesheet" href="/assets/css/landing.css">
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;">
    <div class="card" style="max-width:400px;width:100%;margin:2rem;">
        <div style="text-align:center;margin-bottom:2rem;">
            <img src="/uploads/baykuz-logo-light.png" alt="Baykuş" height="50">
            <h2 style="margin-top:1rem;">Giriş Yap</h2>
        </div>
        
        <form id="loginForm">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div style="margin-bottom:1rem;">
                <label>E-posta</label>
                <input type="email" name="email" required style="width:100%;padding:0.75rem;margin-top:0.5rem;">
            </div>
            
            <div style="margin-bottom:1.5rem;">
                <label>Şifre</label>
                <input type="password" name="password" required style="width:100%;padding:0.75rem;margin-top:0.5rem;">
            </div>
            
            <button type="submit" class="btn-primary btn-block">Giriş Yap</button>
        </form>
        
        <div style="text-align:center;margin-top:1.5rem;">
            <a href="/register.php" style="color:#00ff9d;">Hesap Oluştur</a>
        </div>
    </div>
    
    <script>
    document.getElementById('loginForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const response = await fetch('/api/auth/login.php', {
            method: 'POST',
            body: JSON.stringify(Object.fromEntries(formData)),
            headers: {'Content-Type': 'application/json'}
        });
        const data = await response.json();
        if (data.success) {
            window.location.href = data.redirect;
        } else {
            alert(data.error || 'Giriş başarısız');
        }
    });
    </script>
</body>
</html>
