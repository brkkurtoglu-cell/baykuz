# 🦉 Baykuş SaaS Platform - Kurulum Rehberi

## 📚 İçindekiler

1. [Hızlı Başlangıç](#hızlı-başlangıç)
2. [Detaylı Kurulum](#detaylı-kurulum)
3. [cPanel Yapılandırması](#cpanel-yapılandırması)
4. [Servis Entegrasyonları](#servis-entegrasyonları)
5. [Sorun Giderme](#sorun-giderme)

---

## Hızlı Başlangıç

### 1. Dosyaları Yükleyin

cPanel File Manager'dan veya FTP ile:

```bash
# Ana dizine yükleyin ve çıkartın
cd /home/kullanici/public_html/
tar -xzf baykuz-saas-production-ready.tar.gz
```

### 2. Composer Bağımlılıklarını Yükleyin

cPanel Terminal'den:

```bash
cd baykuz-saas
composer install --optimize-autoloader --no-dev
```

**Composer yoksa:**
```bash
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php
php composer.phar install --optimize-autoloader --no-dev
```

### 3. Kurulum Sihirbazını Çalıştırın

Tarayıcıda: `https://baykuz.com/setup.php`

---

## Detaylı Kurulum

### Adım 1: Sistem Gereksinimlerini Kontrol Edin

Kurulum sihirbazı otomatik kontrol eder:

- ✅ PHP 8.1+
- ✅ PDO + PDO_MySQL
- ✅ cURL, JSON, MBString, OpenSSL
- ✅ Yazma izinleri

### Adım 2: Veritabanı Oluşturun

#### cPanel'den:

1. MySQL Databases > Create New Database
2. Database Name: `baykuz_db` (veya istediğiniz isim)
3. Create New User
4. Add User to Database > ALL PRIVILEGES

#### Kurulum formunda:

```
Sunucu: localhost
Port: 3306
Veritabanı Adı: kullanici_baykuz_db
Kullanıcı: kullanici_baykuz_user
Şifre: güvenli_şifre
```

### Adım 3: Admin Kullanıcısı Oluşturun

Son adımda:

```
Ad Soyad: Admin İsminiz
E-posta: admin@baykuz.com
Şifre: (Min 8 karakter)
```

### Adım 4: Dosya İzinlerini Ayarlayın

Terminal veya File Manager'dan:

```bash
# Ana dizin
chmod -R 755 baykuz-saas/

# Yazılabilir klasörler
chmod -R 777 baykuz-saas/public/uploads/
chmod -R 777 baykuz-saas/storage/logs/

# Güvenlik için .env
chmod 600 baykuz-saas/.env
```

---

## cPanel Yapılandırması

### DocumentRoot Ayarı

**Yöntem 1: Domain Settings (Önerilen)**

cPanel > Domains > baykuz.com > Manage:
```
Document Root: /home/kullanici/public_html/baykuz-saas/public
```

**Yöntem 2: .htaccess ile Yönlendirme**

Proje zaten .htaccess içeriyor, otomatik yönlendirir.

### Subdomain Kurulumu (Opsiyonel)

```
app.baykuz.com    → /baykuz-saas/public
api.baykuz.com    → /baykuz-saas/api
admin.baykuz.com  → /baykuz-saas/public (admin panel)
```

### Cron Jobs

cPanel > Cron Jobs > Add New Cron Job:

**1. Queue Worker (Her Dakika)**
```
* * * * * cd /home/kullanici/public_html/baykuz-saas && php cron/queue-worker.php
```

**2. Temizlik (Her 5 Dakika)**
```
*/5 * * * * cd /home/kullanici/public_html/baykuz-saas && php cron/cleanup.php
```

**3. Günlük Raporlar (Her Gece 00:00)**
```
0 0 * * * cd /home/kullanici/public_html/baykuz-saas && php cron/daily-reports.php
```

### SSL Sertifikası

cPanel > SSL/TLS Status > Run AutoSSL

veya Let's Encrypt kurulu ise otomatik aktif olur.

---

## Servis Entegrasyonları

### Pusher (Gerçek Zamanlı Mesajlaşma)

#### 1. Hesap Oluşturun

https://pusher.com/signup

#### 2. Yeni Channels App Oluşturun

- App Name: `Baykuş Production`
- Cluster: `eu` (Avrupa)
- Tech Stack: `PHP`

#### 3. Credentials'ı Kopyalayın

Dashboard > App Keys:
```
App ID: 1234567
Key: abcd1234efgh5678
Secret: xyz9876543
Cluster: eu
```

#### 4. .env Dosyasını Güncelleyin

```bash
nano /home/kullanici/public_html/baykuz-saas/.env
```

```env
PUSHER_APP_ID=1234567
PUSHER_KEY=abcd1234efgh5678
PUSHER_SECRET=xyz9876543
PUSHER_CLUSTER=eu
PUSHER_USE_TLS=true
```

### Meta (WhatsApp Business API)

#### Her Firma Kendi Bağlantısını Yapar

1. Firma admin'i giriş yapar
2. Settings > Integrations > WhatsApp
3. "Connect WhatsApp" butonuna tıklar
4. Meta Developer hesabıyla giriş yapar
5. **Embedded Signup** akışını takip eder:
   - Business Portfolio seçer
   - WhatsApp Business Account oluşturur veya seçer
   - Telefon numarası ekler
   - İzinleri onaylar

#### Webhook URL

Meta Developer Console'da:
```
Callback URL: https://baykuz.com/api/webhooks/meta.php
Verify Token: .env dosyasındaki META_WEBHOOK_VERIFY_TOKEN
```

Subscribe to:
- `messages`
- `message_template_status_update`
- `messaging` (Facebook/Instagram için)

### Gemini AI (Google)

#### 1. API Key Alın

https://makersuite.google.com/app/apikey

#### 2. .env'ye Ekleyin

```env
GEMINI_API_KEY=AIzaSyXXXXXXXXXXXXXXXXXXXXX
GEMINI_MODEL=gemini-1.5-flash
```

### Groq AI

#### 1. API Key Alın

https://console.groq.com/keys

#### 2. .env'ye Ekleyin

```env
GROQ_API_KEY=gsk_XXXXXXXXXXXXXXXXXXXXXXXX
GROQ_MODEL=llama-3.3-70b-versatile
```

### Moka Ödeme

#### Test Ortamı

```env
MOKA_DEALER_CODE=test_dealer
MOKA_USERNAME=test_user
MOKA_PASSWORD=test_pass
MOKA_API_URL=https://service.testmoka.com
```

#### Canlı Ortam

Moka'dan aldığınız bilgilerle:
```env
MOKA_DEALER_CODE=your_dealer_code
MOKA_USERNAME=your_username
MOKA_PASSWORD=your_password
MOKA_API_URL=https://service.moka.com
```

---

## Sorun Giderme

### "500 Internal Server Error"

**Çözüm 1: Error Log Kontrol**
```bash
tail -f /home/kullanici/public_html/baykuz-saas/storage/logs/$(date +%Y-%m-%d).log
```

**Çözüm 2: .htaccess Kontrol**
```bash
# Dosya var mı?
ls -la /home/kullanici/public_html/baykuz-saas/.htaccess

# İçeriği doğru mu?
cat .htaccess
```

**Çözüm 3: PHP Versiyonu**

cPanel > Select PHP Version > 8.1 veya üstü

### "Database Connection Failed"

**Kontroller:**

1. Veritabanı mevcut mu?
```bash
mysql -u kullanici_baykuz_user -p
> SHOW DATABASES;
> USE kullanici_baykuz_db;
> SHOW TABLES;
```

2. .env doğru mu?
```bash
cat .env | grep DB_
```

3. Kullanıcı izinleri var mı?
```sql
SHOW GRANTS FOR 'kullanici_baykuz_user'@'localhost';
```

### "Composer Command Not Found"

**Manuel Kurulum:**

```bash
cd /home/kullanici/public_html/baykuz-saas
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php
php composer.phar install --optimize-autoloader --no-dev
```

### "File Upload Failed"

**İzinleri Kontrol:**

```bash
chmod -R 777 public/uploads/
chown -R kullanici:kullanici public/uploads/
```

**PHP Limitleri:**

cPanel > Select PHP Version > Options:
```
upload_max_filesize: 10M
post_max_size: 10M
memory_limit: 256M
max_execution_time: 300
```

### "Cron Job Çalışmıyor"

**Test Edin:**

```bash
cd /home/kullanici/public_html/baykuz-saas
php cron/queue-worker.php
```

Hata yoksa cron path'i kontrol edin:
```bash
which php
# Çıktı: /usr/bin/php veya /usr/local/bin/php

# Cron'da tam path kullanın:
* * * * * /usr/bin/php /home/kullanici/public_html/baykuz-saas/cron/queue-worker.php
```

### "Pusher Connection Error"

**Kontrol:**

1. Credentials doğru mu?
```bash
cat .env | grep PUSHER_
```

2. Firewall engeli var mı?
```php
// Test scripti
<?php
require 'vendor/autoload.php';
$pusher = new Pusher\Pusher(
    'your_key',
    'your_secret',
    'your_app_id',
    ['cluster' => 'eu']
);
$pusher->trigger('test-channel', 'test-event', ['message' => 'hello']);
echo 'OK';
```

### "Meta Webhook Verification Failed"

**Verify Token Kontrol:**

```bash
cat .env | grep META_WEBHOOK_VERIFY_TOKEN
```

Meta Developer Console'da aynı token'ı kullanın.

**Signature Doğrulama:**

`api/webhooks/meta.php` dosyasında:
```php
// Geçici olarak devre dışı bırak (sadece test için!)
// if (!verifyMetaSignature($payload, $signature)) {
//     http_response_code(403);
//     exit;
// }
```

---

## İlk Giriş ve Yapılandırma

### 1. Admin Girişi

https://baykuz.com/login.php

```
E-posta: setup'ta oluşturduğunuz e-posta
Şifre: setup'ta belirlediğiniz şifre
```

### 2. İlk Firma Oluşturma

Dashboard > Companies > Add New Company:

```
Firma Adı: Örnek Firma Ltd.
Slug: ornek-firma (otomatik oluşur)
E-posta: firma@example.com
Plan: Yavru Baykuş (değiştirilebilir)
```

### 3. Firma Admin Kullanıcısı

Firma oluşturulduktan sonra admin kullanıcı ekleyin:

```
Ad Soyad: Firma Yöneticisi
E-posta: yonetici@example.com
Rol: Admin
```

### 4. Meta App Bağlantısı

Firma admin'i olarak giriş yapın:

1. Settings > Integrations > WhatsApp
2. "Connect WhatsApp Business API"
3. Meta login ve izinler
4. Telefon numarası seçimi/ekleme
5. Webhook otomatik yapılandırılır

### 5. Test Mesajı

WhatsApp'tan bağlı numaraya mesaj gönderin, panelde görünmeli.

---

## Ek Kaynaklar

- **Teknik Doküman v1**: `docs/Baykuz_Teknik_Dokuman_v1.docx`
- **Teknik Doküman v2**: `docs/Baykuz_Teknik_Dokuman_v2.docx`
- **API Dokümantasyonu**: README.md içinde
- **GitHub Issues**: Sorun bildirimi için

---

## Destek

E-posta: destek@baykuz.com  
Dokümantasyon: https://docs.baykuz.com

**🦉 Başarılar dileriz!**
