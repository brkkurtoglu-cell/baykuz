<?php

return [
    'default' => 'gemini', // Primary AI service
    'fallback' => 'groq',  // Fallback service
    
    'gemini' => [
        'api_key' => getenv('GEMINI_API_KEY'),
        'model' => getenv('GEMINI_MODEL') ?: 'gemini-1.5-flash',
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        'max_tokens' => 2048,
        'temperature' => 0.7,
    ],
    
    'groq' => [
        'api_key' => getenv('GROQ_API_KEY'),
        'model' => getenv('GROQ_MODEL') ?: 'llama-3.3-70b-versatile',
        'base_url' => getenv('GROQ_API_BASE') ?: 'https://api.groq.com/openai/v1',
        'max_tokens' => 2048,
        'temperature' => 0.7,
    ],
    
    // AI Features
    'features' => [
        'reply_suggestions' => true,
        'personality_analysis' => true,
        'company_analysis' => true,
        'sentiment_analysis' => true,
        'auto_reply' => true,
        'translation' => true,
        'summary' => true,
    ],
    
    // Prompts
    'prompts' => [
        'reply_suggest' => "Sen bir müşteri temsilcisi asistanısın. Müşterinin mesajına profesyonel, yardımcı ve samimi bir yanıt öner. Yanıtı doğrudan ver, açıklama yapma.",
        'personality' => "Bu müşterinin mesajlarını analiz et ve kişilik özelliklerini JSON formatında döndür: {tone, communication_style, urgency_level, satisfaction}",
        'company' => "Bu e-posta domain'ine ait firma hakkında kısa bilgi ver: sektör, büyüklük tahminleri, özellikler.",
        'sentiment' => "Bu mesajın duygusal tonunu belirle: positive, neutral veya negative. Sadece kelime döndür.",
    ],
];
