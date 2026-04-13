<?php

return [
    'name' => getenv('APP_NAME') ?: 'Baykuş',
    'env' => getenv('APP_ENV') ?: 'production',
    'debug' => filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN),
    'url' => getenv('APP_URL') ?: 'https://baykuz.com',
    'timezone' => getenv('APP_TIMEZONE') ?: 'Europe/Istanbul',
    
    'paths' => [
        'root' => dirname(__DIR__, 2),
        'app' => dirname(__DIR__),
        'public' => dirname(__DIR__, 2) . '/public',
        'storage' => dirname(__DIR__, 2) . '/storage',
        'uploads' => dirname(__DIR__, 2) . '/public/uploads',
        'logs' => dirname(__DIR__, 2) . '/storage/logs',
    ],
    
    'security' => [
        'jwt_secret' => getenv('JWT_SECRET'),
        'encryption_key' => getenv('ENCRYPTION_KEY'),
        'session_lifetime' => (int) getenv('SESSION_LIFETIME') ?: 120,
        'session_cookie' => getenv('SESSION_COOKIE_NAME') ?: 'baykuz_session',
    ],
    
    'upload' => [
        'max_size' => (int) getenv('MAX_UPLOAD_SIZE') ?: 10485760, // 10MB
        'allowed_types' => explode(',', getenv('ALLOWED_FILE_TYPES') ?: 'jpg,jpeg,png,gif,pdf,mp4,mp3,webp'),
    ],
    
    'rate_limit' => [
        'per_minute' => (int) getenv('RATE_LIMIT_PER_MINUTE') ?: 60,
        'api_limit' => (int) getenv('API_RATE_LIMIT') ?: 100,
    ],
];
