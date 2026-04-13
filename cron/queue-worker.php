<?php
/**
 * Baykuş - Queue Worker
 * Runs every minute via cron
 */

require_once __DIR__ . '/../vendor/autoload.php';

loadEnv();

$pdo = db();

// Process jobs from queue
$stmt = $pdo->prepare(
    "SELECT * FROM queue_jobs 
     WHERE reserved_at IS NULL 
     AND available_at <= NOW() 
     ORDER BY id ASC 
     LIMIT 10"
);

$stmt->execute();
$jobs = $stmt->fetchAll();

foreach ($jobs as $job) {
    // Mark as reserved
    $updateStmt = $pdo->prepare(
        "UPDATE queue_jobs SET reserved_at = NOW(), attempts = attempts + 1 WHERE id = ?"
    );
    $updateStmt->execute([$job['id']]);
    
    try {
        $payload = json_decode($job['payload'], true);
        
        // Process based on queue type
        switch ($job['queue']) {
            case 'webhooks':
                processWebhook($payload);
                break;
                
            case 'emails':
                processEmail($payload);
                break;
                
            case 'ai':
                processAI($payload);
                break;
        }
        
        // Delete successful job
        $pdo->prepare("DELETE FROM queue_jobs WHERE id = ?")->execute([$job['id']]);
        
    } catch (Exception $e) {
        logMessage("Queue job failed: " . $e->getMessage(), 'error');
        
        // Retry logic
        if ($job['attempts'] >= 3) {
            // Max attempts reached, delete
            $pdo->prepare("DELETE FROM queue_jobs WHERE id = ?")->execute([$job['id']]);
        } else {
            // Reset reservation, try again later
            $pdo->prepare(
                "UPDATE queue_jobs SET reserved_at = NULL, available_at = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE id = ?"
            )->execute([$job['id']]);
        }
    }
}

function processWebhook($payload) {
    $client = new GuzzleHttp\Client();
    
    $client->post($payload['url'], [
        'json' => $payload['data'],
        'headers' => [
            'Content-Type' => 'application/json',
            'User-Agent' => 'Baykuz-Webhook/1.0'
        ],
        'timeout' => 10
    ]);
}

function processEmail($payload) {
    // Email sending logic
    // Using PHPMailer or similar
}

function processAI($payload) {
    // Batch AI processing
}

logMessage('Queue worker completed: ' . count($jobs) . ' jobs processed');
