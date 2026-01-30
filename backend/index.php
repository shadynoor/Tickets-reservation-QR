<?php
header("Access-Control-Allow-Origin: http://localhost:4200");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Autoloader
spl_autoload_register(function ($class_name) {
    // Convert namespace to file path
    // Config\Database -> src/Config/Database.php
    $path = __DIR__ . '/src/' . str_replace('\\', '/', $class_name) . '.php';
    if (file_exists($path)) {
        require_once $path;
    }
});

use Controllers\UserController;
use Controllers\EventController;
use Controllers\AdminController;
use Controllers\TicketController;

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$parts = explode('/', trim($uri, '/'));

// Expected: api / resource / action
// parts[0] = api
// parts[1] = resource (users, events, admin)
// parts[2] = action or id

if (!isset($parts[0])) {
    http_response_code(404);
    echo json_encode(["message" => "Welcome to Ticket Reservation API. Please specify a resource (e.g., /events)."]);
    exit();
}

// Adjust based on your folder structure.
// If your URL is domain.com/api/events, parts[0] is 'api', parts[1] is 'events'.
// If your URL is api.domain.com/events, parts[0] is 'events'.

$resourceIndex = 0;
if ($parts[0] === 'api') {
    $resourceIndex = 1;
}

$resource = $parts[$resourceIndex] ?? null;
$action = $parts[$resourceIndex + 1] ?? null;

$db = (new \Config\Database())->getConnection();

// Simple Router
switch ($resource) {
    case 'users':
        $controller = new UserController($db);
        if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->register();
        } else {
            http_response_code(404);
            echo json_encode(["message" => "User endpoint not found"]);
        }
        break;

    case 'events':
        $controller = new EventController($db);
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            if ($action) {
                // Get single event if needed, or maybe action is 'list'
                // For now, assume GET /api/events returns list
                // If ID is provided: GET /api/events/1
                 $controller->getEvent($action); // $action here is ID
            } else {
                $controller->getAllEvents();
            }
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Admin only usually, but for simplicity here we might allow it or check auth
            // The requirements say "Admin has permission to create new event options"
            // So this should probably be protected or under /admin/events
            // But RESTful suggests POST /events. We will check auth inside controller.
            $controller->createEvent();
        }
        break;

    case 'tickets':
        $controller = new TicketController($db);
        if ($action === 'verify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->verify();
        }
        break;

    case 'admin':
        $controller = new AdminController($db);
        if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->login();
        } elseif ($action === 'dashboard' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $controller->getDashboardStats();
        } elseif ($action === 'tickets' && $_SERVER['REQUEST_METHOD'] === 'POST') {
             // Update ticket quota
             $controller->updateQuota();
        } elseif ($action === 'events' && $_SERVER['REQUEST_METHOD'] === 'POST') {
             $controller->createEvent();
        } elseif ($action === 'events' && $_SERVER['REQUEST_METHOD'] === 'DELETE') {
             $controller->deleteEvent();
        } else {
            http_response_code(404);
            echo json_encode(["message" => "Admin endpoint not found"]);
        }
        break;

    default:
        http_response_code(404);
        echo json_encode(["message" => "Resource not found"]);
        break;
}
