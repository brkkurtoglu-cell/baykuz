<?php
/**
 * Baykuş SaaS Platform - Helper Functions
 */

use Dotenv\Dotenv;

/**
 * Load environment variables
 */
function loadEnv() {
    $envPath = dirname(__DIR__, 2);
    if (file_exists($envPath . '/.env')) {
        $dotenv = Dotenv::createImmutable($envPath);
        $dotenv->load();
    }
}

/**
 * Get configuration value
 */
function config($key, $default = null) {
    static $config = [];
    
    $parts = explode('.', $key);
    $file = array_shift($parts);
    
    if (!isset($config[$file])) {
        $configPath = __DIR__ . "/config/{$file}.php";
        if (file_exists($configPath)) {
            $config[$file] = require $configPath;
        } else {
            return $default;
        }
    }
    
    $value = $config[$file];
    foreach ($parts as $part) {
        if (!isset($value[$part])) {
            return $default;
        }
        $value = $value[$part];
    }
    
    return $value;
}

/**
 * Get database connection
 */
function db() {
    static $pdo = null;
    
    if ($pdo === null) {
        $dbConfig = config('database');
        $dsn = sprintf(
            "%s:host=%s;port=%s;dbname=%s;charset=%s",
            $dbConfig['driver'],
            $dbConfig['host'],
            $dbConfig['port'],
            $dbConfig['database'],
            $dbConfig['charset']
        );
        
        $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], $dbConfig['options']);
    }
    
    return $pdo;
}

/**
 * Encrypt sensitive data
 */
function encrypt($data) {
    $key = config('app.security.encryption_key');
    if (!$key) {
        throw new Exception('Encryption key not set');
    }
    
    $iv = openssl_random_pseudo_bytes(16);
    $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
    
    return base64_encode($iv . $encrypted);
}

/**
 * Decrypt sensitive data
 */
function decrypt($data) {
    $key = config('app.security.encryption_key');
    if (!$key) {
        throw new Exception('Encryption key not set');
    }
    
    $data = base64_decode($data);
    $iv = substr($data, 0, 16);
    $encrypted = substr($data, 16);
    
    return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
}

/**
 * Generate JWT token
 */
function generateJWT($payload, $expiresIn = 3600) {
    $secret = config('app.security.jwt_secret');
    
    $header = base64_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
    
    $payload['iat'] = time();
    $payload['exp'] = time() + $expiresIn;
    $payload = base64_encode(json_encode($payload));
    
    $signature = hash_hmac('sha256', "$header.$payload", $secret, true);
    $signature = base64_encode($signature);
    
    return "$header.$payload.$signature";
}

/**
 * Verify JWT token
 */
function verifyJWT($token) {
    $secret = config('app.security.jwt_secret');
    
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return false;
    }
    
    [$header, $payload, $signature] = $parts;
    
    $validSignature = base64_encode(
        hash_hmac('sha256', "$header.$payload", $secret, true)
    );
    
    if ($signature !== $validSignature) {
        return false;
    }
    
    $payload = json_decode(base64_decode($payload), true);
    
    if (isset($payload['exp']) && $payload['exp'] < time()) {
        return false;
    }
    
    return $payload;
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate random string
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Sanitize input
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Get user IP address
 */
function getClientIP() {
    $keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (isset($_SERVER[$key])) {
            return $_SERVER[$key];
        }
    }
    return '0.0.0.0';
}

/**
 * Log message
 */
function logMessage($message, $level = 'info', $context = []) {
    $logPath = config('app.paths.logs');
    if (!is_dir($logPath)) {
        mkdir($logPath, 0755, true);
    }
    
    $logFile = $logPath . '/' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = $context ? json_encode($context) : '';
    
    $logEntry = "[$timestamp] [$level] $message $contextStr" . PHP_EOL;
    file_put_contents($logFile, $logEntry, FILE_APPEND);
}

/**
 * Redirect to URL
 */
function redirect($url, $statusCode = 302) {
    header("Location: $url", true, $statusCode);
    exit;
}

/**
 * JSON response
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Get current user from session/JWT
 */
function currentUser() {
    session_start();
    return $_SESSION['user'] ?? null;
}

/**
 * Check if user is authenticated
 */
function isAuthenticated() {
    return currentUser() !== null;
}

/**
 * Check user role
 */
function hasRole($role) {
    $user = currentUser();
    return $user && $user['role'] === $role;
}

/**
 * Format bytes to human readable
 */
function formatBytes($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    
    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * Upload file
 */
function uploadFile($file, $directory = 'uploads') {
    $uploadPath = config('app.paths.public') . '/' . $directory;
    
    if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0755, true);
    }
    
    $allowedTypes = config('app.upload.allowed_types');
    $maxSize = config('app.upload.max_size');
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($extension, $allowedTypes)) {
        throw new Exception('Dosya tipi desteklenmiyor');
    }
    
    if ($file['size'] > $maxSize) {
        throw new Exception('Dosya boyutu çok büyük');
    }
    
    $filename = uniqid() . '.' . $extension;
    $destination = $uploadPath . '/' . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Dosya yüklenemedi');
    }
    
    return $directory . '/' . $filename;
}

/**
 * Generate slug from string
 */
function slugify($text) {
    $text = mb_strtolower($text, 'UTF-8');
    
    $tr = ['ı' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c'];
    $text = strtr($text, $tr);
    
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    $text = trim($text, '-');
    
    return $text;
}

/**
 * Time ago helper
 */
function timeAgo($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;
    
    if ($diff < 60) return 'az önce';
    if ($diff < 3600) return floor($diff / 60) . ' dakika önce';
    if ($diff < 86400) return floor($diff / 3600) . ' saat önce';
    if ($diff < 604800) return floor($diff / 86400) . ' gün önce';
    
    return date('d.m.Y H:i', $time);
}

/**
 * Truncate text
 */
function truncate($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    
    return mb_substr($text, 0, $length) . $suffix;
}

/**
 * CSRF Token generation
 */
function generateCSRFToken() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * CSRF Token verification
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Send Pusher event
 */
function sendPusherEvent($channel, $event, $data) {
    try {
        $pusher = new Pusher\Pusher(
            config('pusher.key'),
            config('pusher.secret'),
            config('pusher.app_id'),
            config('pusher.options')
        );
        
        $pusher->trigger($channel, $event, $data);
        return true;
    } catch (Exception $e) {
        logMessage('Pusher error: ' . $e->getMessage(), 'error');
        return false;
    }
}

/**
 * Queue job for cron processing
 */
function queueJob($queue, $payload) {
    $pdo = db();
    
    $stmt = $pdo->prepare(
        "INSERT INTO queue_jobs (queue, payload, available_at) VALUES (?, ?, NOW())"
    );
    
    return $stmt->execute([$queue, json_encode($payload)]);
}
