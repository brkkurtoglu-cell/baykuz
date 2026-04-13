<?php

return [
    'api_version' => getenv('META_API_VERSION') ?: 'v21.0',
    'base_url' => 'https://graph.facebook.com',
    'webhook_verify_token' => getenv('META_WEBHOOK_VERIFY_TOKEN'),
    
    // Platform URLs
    'urls' => [
        'graph' => 'https://graph.facebook.com',
        'business' => 'https://business.facebook.com',
    ],
    
    // Rate limits
    'rate_limits' => [
        'messages_per_second' => 80,
        'messages_per_minute' => 1000,
    ],
    
    // Supported message types
    'message_types' => [
        'text', 'image', 'video', 'audio', 'file', 'location',
        'sticker', 'contact_card', 'template', 'interactive', 'reaction'
    ],
    
    // Template categories
    'template_categories' => [
        'MARKETING', 'UTILITY', 'AUTHENTICATION'
    ],
];
