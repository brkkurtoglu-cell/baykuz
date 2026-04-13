<?php

return [
    'app_id' => getenv('PUSHER_APP_ID'),
    'key' => getenv('PUSHER_KEY'),
    'secret' => getenv('PUSHER_SECRET'),
    'cluster' => getenv('PUSHER_CLUSTER') ?: 'eu',
    'use_tls' => filter_var(getenv('PUSHER_USE_TLS'), FILTER_VALIDATE_BOOLEAN) ?? true,
    
    'options' => [
        'cluster' => getenv('PUSHER_CLUSTER') ?: 'eu',
        'useTLS' => true,
    ],
    
    // Event names
    'events' => [
        'new_message' => 'new-message',
        'message_read' => 'message-read',
        'typing' => 'typing',
        'agent_status' => 'agent-status',
        'conversation_assigned' => 'conversation-assigned',
        'notification' => 'notification',
    ],
];
