# 🦉 Baykuş SaaS Platform

**WhatsApp Business API İletişim Yönetim Platformu**

Modern, yapay zeka destekli çoklu kanal müşteri hizmetleri platformu. WhatsApp Business API, Facebook Messenger, Instagram DM ve Web Widget'larınızı tek bir panelden yönetin.

## ✨ Özellikler

- 🦉 **AI Destekli Yanıtlar** - Gemini ve Groq ile otomatik cevap önerileri
- 📱 **Çoklu Kanal** - WhatsApp, Facebook, Instagram, Twitter, Web Widget
- ⚡ **Gerçek Zamanlı** - Pusher entegrasyonu ile anlık mesajlaşma
- 👥 **Akıllı Atama** - Otomatik agent yönlendirme ve yük dengeleme
- 📊 **Detaylı Raporlama** - Performans metrikleri ve analitikler
- 🔒 **KVKK Uyumlu** - Güvenli veri işleme
- 🎨 **Modern UI** - Baykuş temalı arayüz
- 🌙 **Dark Mode** - Göz dostu tasarım

## 📋 Gereksinimler

### Sunucu Gereksinimleri
- PHP >= 8.1
- MySQL >= 8.0
- Apache/Nginx web server
- SSL sertifikası (HTTPS zorunlu)
- Composer
- Cron job desteği

### PHP Extension'ları
- PDO ve PDO_MySQL
- cURL
- JSON
- MBString
- OpenSSL
- GD (resim işleme için)

### Dış Servisler (Opsiyonel - Daha Sonra Eklenebilir)
- Pusher hesabı (Gerçek zamanlı mesajlaşma)
- Meta Developer hesabı (WhatsApp/Facebook/Instagram)
- Google Cloud hesabı (Gemini AI)
- Groq API anahtarı
- Moka ödeme hesabı

## 🚀 Kurulum

### 1. Dosyaları Yükleyin

```bash
# Dosyaları sunucunuza yükleyin
# cPanel File Manager veya FTP kullanabilirsiniz

# Örnek dizin yapısı:
/home/kullanici/public_html/
├── baykuz-saas/
│   ├── public/          # DocumentRoot burası olmalı
│   ├── app/
│   ├── database/
│   ├── vendor/
│   └── ...
```

### 2. Composer Bağımlılıklarını Yükleyin

```bash
cd baykuz-saas
composer install --optimize-autoloader --no-dev
```

cPanel'de Composer yoksa:
1. Terminal'den: `php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"`
2. `php composer-setup.php`
3. `php composer.phar install --optimize-autoloader --no-dev`

### 3. Kurulum Sihirbazını Çalıştırın

Tarayıcınızda `https://baykuz.com/setup.php` adresini açın ve adımları izleyin:

1. **Sistem Gereksinimleri** - Otomatik kontrol
2. **Veritabanı Yapılandırması** - MySQL bilgilerinizi girin
3. **Veritabanı Kurulumu** - Tablolar otomatik oluşturulur
4. **Admin Kullanıcısı** - Super admin hesabınızı oluşturun

### 4. DocumentRoot'u Ayarlayın

cPanel > Domains > domain.com > Document Root:
```
/home/kullanici/public_html/baykuz-saas/public
```

Ya da .htaccess ile yönlendirme yapın (zaten proje dahilinde mevcut).

### 5. Dosya İzinlerini Ayarlayın

```bash
chmod -R 755 baykuz-saas/
chmod -R 777 baykuz-saas/public/uploads/
chmod -R 777 baykuz-saas/storage/logs/
chmod 600 baykuz-saas/.env
```

### 6. Cron Job Ekleyin

cPanel > Cron Jobs:

```bash
# Her dakika queue işlemlerini çalıştır
* * * * * cd /home/kullanici/public_html/baykuz-saas && php cron/queue-worker.php

# Her 5 dakikada bir temizlik
*/5 * * * * cd /home/kullanici/public_html/baykuz-saas && php cron/cleanup.php

# Günlük raporlar (sabah 00:00)
0 0 * * * cd /home/kullanici/public_html/baykuz-saas && php cron/daily-reports.php
```

## 🔧 Yapılandırma

### Pusher (Gerçek Zamanlı Mesajlaşma)

1. https://pusher.com adresinde hesap oluşturun
2. Yeni bir "Channels" app oluşturun
3. `.env` dosyasını düzenleyin:

```env
PUSHER_APP_ID=your_app_id
PUSHER_KEY=your_key
PUSHER_SECRET=your_secret
PUSHER_CLUSTER=eu
```

### Meta API (WhatsApp/Facebook/Instagram)

Her firma kendi Meta App'ini bağlayacak. Admin panelden:

1. Settings > Integrations > Meta
2. "Connect Meta App" butonuna tıklayın
3. Meta Developer hesabınızla giriş yapın
4. WhatsApp Business API'yi aktifleştirin
5. Embedded Signup akışını tamamlayın

### AI Servisleri

#### Gemini (Google)

```env
GEMINI_API_KEY=your_gemini_api_key
GEMINI_MODEL=gemini-1.5-flash
```

#### Groq

```env
GROQ_API_KEY=your_groq_api_key
GROQ_MODEL=llama-3.3-70b-versatile
```

### Moka Ödeme

```env
MOKA_DEALER_CODE=your_dealer_code
MOKA_USERNAME=your_username
MOKA_PASSWORD=your_password
```

## 📱 Kullanım

### Giriş

1. `https://baykuz.com/login.php` adresine gidin
2. Setup sırasında oluşturduğunuz admin bilgileriyle giriş yapın

### İlk Firma Oluşturma

1. Super Admin Dashboard > Companies > Add New
2. Firma bilgilerini doldurun
3. Admin kullanıcı oluşturun
4. Firma admin'i Meta App'ini bağlasın

### WhatsApp Widget Ekleme

Firmanın web sitesine şu kodu ekleyin:

```html
<script src="https://baykuz.com/widget/widget.js"
    data-company="firma-slug"
    data-color="#00ff9d"
    data-position="bottom-right"
    async>
</script>
```

## 📊 Paket Yapısı

```
baykuz-saas/
├── app/
│   ├── config/          # Yapılandırma dosyaları
│   ├── controllers/     # Controller sınıfları
│   ├── models/          # Model sınıfları
│   ├── services/        # AI, WhatsApp, Pusher servisleri
│   ├── middleware/      # Auth, rate limiting
│   └── views/           # Görünüm dosyaları
├── public/              # Web root (DocumentRoot)
│   ├── assets/          # CSS, JS, resimler
│   ├── uploads/         # Kullanıcı yüklemeleri
│   └── index.php        # Landing page
├── api/
│   ├── v1/              # REST API endpoints
│   └── webhooks/        # Meta, Twitter webhook'ları
├── database/
│   ├── schema.sql       # Veritabanı şeması
│   └── migrations/      # Migration dosyaları
├── cron/                # Zamanlanmış işler
├── vendor/              # Composer paketleri
├── .env                 # Çevre değişkenleri (kurulumda oluşturulur)
├── .htaccess            # Apache yapılandırması
├── composer.json        # PHP bağımlılıkları
└── setup.php            # Kurulum sihirbazı
```

## 🔐 Güvenlik

- Tüm şifreler bcrypt ile hash'lenir
- API anahtarları ve tokenlar AES-256 ile şifrelenir
- CSRF koruması tüm formlarda aktif
- XSS ve SQL Injection koruması
- Rate limiting (API ve login)
- HTTPS zorunlu
- Webhook signature doğrulaması

## 🐛 Sorun Giderme

### "500 Internal Server Error"

1. `.htaccess` dosyasını kontrol edin
2. PHP error log'larına bakın: `storage/logs/`
3. Dosya izinlerini kontrol edin

### "Database Connection Failed"

1. `.env` dosyasındaki DB bilgilerini kontrol edin
2. MySQL kullanıcısının uzaktan erişim izni olduğundan emin olun
3. Veritabanının mevcut olduğunu kontrol edin

### "Composer Not Found"

cPanel Terminal'de:
```bash
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php
php composer.phar install
```

### Webhook Çalışmıyor

1. URL'nin HTTPS olduğundan emin olun
2. Webhook verify token'ı kontrol edin
3. Meta webhook logs'ları inceleyin

## 📞 Destek

- Dokümantasyon: https://docs.baykuz.com
- E-posta: destek@baykuz.com
- GitHub Issues: https://github.com/baykuz/saas-platform

## 📄 Lisans

Proprietary - Tüm hakları saklıdır © 2026 Baykuş

## 🎉 Katkıda Bulunanlar

- **AI Assistant**: Lovable AI
- **Geliştirici**: [Adınız]
- **Tasarım**: Baykuş ekibi

---

**🦉 Baykuş ile müşteri hizmetleriniz her an uyanık!**
