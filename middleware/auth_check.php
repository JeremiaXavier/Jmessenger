<?php
// middleware/auth_check.php
// The PHP equivalent of your Express protectRoute middleware.

// Check if the PDO connection object exists (must be included before this file in controller)
if (!isset($pdo)) {
    http_response_code(500); 
    echo json_encode(['success' => false, 'message' => 'Internal server error: DB not connected.']);
    exit;
}

// 1. Get token from Authorization header (Frontend must send it as 'Bearer [token]')
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
// Fallback check for the custom 'token' header (based on your frontend code)
if (empty($authHeader)) {
    $authHeader = $_SERVER['HTTP_TOKEN'] ?? '';
    // If using the custom 'token' header, we don't expect 'Bearer ', so treat the whole header value as the token.
    $type = 'Token'; // Placeholder type
    $token = $authHeader;
} else {
    // If using the 'Authorization' header, split the "Bearer " prefix.
    @list($type, $token) = explode(' ', $authHeader, 2);
    // Use @list to suppress warning if explode fails (i.e., header is empty or malformed)
}

// Check if a token was received
if (empty($token) || (strtolower($type) === 'bearer' && empty($token)) ) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Token required.']);
    exit;
}

// --- 2. Validate Token (UPDATED FOR NEW FORMAT) ---

// The new token format is: PAYLOAD.RANDOM_STRING.USER_ID
$token_parts = explode('.', $token);

// We need exactly 3 parts for our custom token structure
if (count($token_parts) !== 3) {
     http_response_code(401); 
     echo json_encode(['success' => false, 'message' => 'Unauthorized: Invalid token format.']);
     exit;
}

// The user ID is the last part of the token structure
$userId = end($token_parts); 

if (!is_numeric($userId)) {
     http_response_code(401); 
     echo json_encode(['success' => false, 'message' => 'Unauthorized: Invalid User ID in token.']);
     exit;
}

// --------------------------------------------------

// 3. Fetch user data (Equivalent to req.user being attached)
try {
    $stmt = $pdo->prepare("SELECT id, fullName, email, bio, profilePic FROM Users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized: User not found.']);
        exit;
    }

    // Success! Set the authenticated user ID and object globally
    $myId = $user['id']; // This is your req.user._id equivalent
    $authUser = $user;   // This is your req.user equivalent

} catch (\PDOException $e) {
    // Log the database error internally
    error_log("Auth DB Error: " . $e->getMessage()); 
    
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error during auth check.']);
    exit;
}
?>