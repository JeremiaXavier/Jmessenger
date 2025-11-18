<?php
// messenger/index.php
// The Front Controller - Rewritten using OOP Style

// --- 1. CORS & Preflight Configuration (MUST be first) ---
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, token");
header("Access-Control-Allow-Credentials: true");

// Handle the OPTIONS Preflight Request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit;
}
// ----------------------------------------------------

session_start();
header('Content-Type: application/json');

/**
 * Class Router
 * Handles URI parsing and matching against defined routes.
 */
class Router {
    protected $routes;
    protected $basePath = 'messenger/';

    public function __construct(array $routes) {
        $this->routes = $routes;
    }

    /**
     * Extracts and cleans the URI path.
     */
    protected function getUri(): string {
        $uri = trim($_SERVER['REQUEST_URI'], '/');
        
        // Strip the base directory 'messenger/'
        if (strpos($uri, $this->basePath) === 0) {
            $uri = substr($uri, strlen($this->basePath));
        }
        
        // Strip off any query string parameters (?id=...)
        return explode('?', $uri)[0];
    }

    /**
     * Executes the matching controller file.
     */
    public function dispatch() {
        $method = $_SERVER['REQUEST_METHOD'];
        $request = $this->getUri();

        foreach ($this->routes as $route_pattern => $method_map) {
            // 1. Convert the route pattern to a safe regex
            $regex_pattern = '#^' . str_replace('/', '\/', $route_pattern) . '$#i';

            // 2. Check if the current REQUEST PATH matches the pattern
            if (preg_match($regex_pattern, $request, $matches)) {
                
                // 3. Check if the current HTTP METHOD is supported for this route
                if (isset($method_map[$method])) {
                    $file_to_include = $method_map[$method];

                    // 4. Extract dynamic parameter if present (matches[1] is the first capture group)
                    if (isset($matches[1])) {
                        $_GET['id'] = $matches[1];
                    }
                    
                    // 5. Execute the correct controller file and exit
                    require $file_to_include;
                    return true;
                }
            }
        }
        return false;
    }
}

/**
 * Function Kernel (The Application Bootstrap)
 * Initializes the router and runs the application.
 */
function runKernel(array $routes) {
    $router = new Router($routes);

    if (!$router->dispatch()) {
        // Handle 404 Not Found
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'API Endpoint Not Found']);
    }
}

// --- 2. ROUTE DEFINITIONS ---

$all_routes = [
    // AUTH ROUTES
    'auth/signup'           => ['POST' => 'auth/signup.php'],
    'auth/login'            => ['POST' => 'auth/login.php'],
    'auth/check'            => ['GET' => 'auth/check.php'],
    'auth/update-profile'   => ['PUT' => 'auth/update.php'], 

    // MESSAGE ROUTES
    'messages/users'        => ['GET' => 'messages/users.php'],
    'messages/(\d+)'        => ['GET' => 'messages/get.php'],    // /messages/{id}
    'messages/mark/(\d+)'   => ['PUT' => 'messages/mark.php'],   // /messages/mark/{id}
    'messages/send/(\d+)'   => ['POST' => 'messages/send.php'],  // /messages/send/{id}
];

// --- 3. APPLICATION EXECUTION ---

runKernel($all_routes);

?>