<?php
/**
 * API Router
 * Routes: /api/v1/{resource}/{id?}/{action?}
 */

require_once __DIR__ . '/../../vendor/autoload.php';
loadEnv();

use Baykuz\Controllers\{ConversationController, DashboardController};

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get request URI
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = str_replace('/api/v1/', '', $uri);
$segments = explode('/', trim($uri, '/'));

$resource = $segments[0] ?? null;
$id = $segments[1] ?? null;
$action = $segments[2] ?? null;

$method = $_SERVER['REQUEST_METHOD'];

// Authenticate API request
if (!authenticateApiRequest()) {
    jsonResponse(['error' => 'Unauthorized'], 401);
}

// Route handlers
switch ($resource) {
    case 'conversations':
        $controller = new ConversationController();
        
        if ($method === 'GET' && !$id) {
            // List conversations
            $controller->index();
            
        } elseif ($method === 'GET' && $id) {
            // Get single conversation
            $controller->show($id);
            
        } elseif ($method === 'POST' && $id && $action === 'messages') {
            // Send message
            $controller->sendMessage();
            
        } elseif ($method === 'POST' && $id && $action === 'assign') {
            // Assign to agent
            $controller->assign();
            
        } elseif ($method === 'POST' && $id && $action === 'close') {
            // Close conversation
            $controller->close($id);
            
        } else {
            jsonResponse(['error' => 'Route not found'], 404);
        }
        break;
        
    case 'dashboard':
        $controller = new DashboardController();
        
        if ($method === 'GET' && $action === 'stats') {
            // Get dashboard stats
            $controller->getStats();
        } else {
            jsonResponse(['error' => 'Route not found'], 404);
        }
        break;
        
    case 'messages':
        // Message endpoints
        jsonResponse(['todo' => 'Message endpoints'], 501);
        break;
        
    case 'contacts':
        // Contact endpoints
        jsonResponse(['todo' => 'Contact endpoints'], 501);
        break;
        
    case 'agents':
        // Agent endpoints
        jsonResponse(['todo' => 'Agent endpoints'], 501);
        break;
        
    default:
        jsonResponse(['error' => 'Invalid resource'], 404);
}

/**
 * Authenticate API request
 */
function authenticateApiRequest()
{
    // Check session auth
    session_start();
    if (isset($_SESSION['user'])) {
        return true;
    }
    
    // Check API key
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? null;
    
    if (!$apiKey) {
        return false;
    }
    
    // Validate API key
    $companyModel = new \Baykuz\Models\Company();
    $company = $companyModel->findByApiKey($apiKey);
    
    if (!$company || !$company['is_active']) {
        return false;
    }
    
    // Set company context
    define('API_COMPANY_ID', $company['id']);
    
    return true;
}
