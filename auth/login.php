<?php
// auth/login.php
require 'db_connect.php'; // Corrected path to go up one level

// --- NEW TOKEN GENERATION FUNCTION ---
function generateSecureToken($userId, $fullName): string {
    // Generate a secure, high-entropy random string
    $randomString = bin2hex(random_bytes(32)); // 64 character hex string
    
    // Create a simple token structure: Base64Encoded(FullName).RandomString.UserID
    // This makes it look complex but keeps the UserID easy to find at the end.
    $payload = base64_encode($fullName);
    
    return $payload . '.' . $randomString . '.' . $userId; 
}
// ------------------------------------

// 1. Get JSON body data
$data = json_decode(file_get_contents('php://input'), true);

$email = $data['email'] ?? null;
$password = $data['password'] ?? null;

if (!$email || !$password) {
    http_response_code(400); 
    echo json_encode(['success' => false, 'message' => 'Missing credentials']);
    exit;
}

try {
    // 2. Find user by email
    $stmt = $pdo->prepare("SELECT id, password, fullName FROM Users WHERE email = ?");
    $stmt->execute([$email]);
    $userData = $stmt->fetch();

    if (!$userData) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
        exit;
    }

    // 3. Compare password
    $isPasswordCorrect = password_verify($password, $userData['password']);

    if (!$isPasswordCorrect) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
        exit;
    }
    
    // --- 4. Generate New Token ---
    $token = generateSecureToken($userData['id'], $userData['fullName']);
    // ----------------------------

    // Fetch the full user data to return
    $stmt = $pdo->prepare("SELECT id, fullName, email, bio, profilePic FROM Users WHERE id = ?");
    $stmt->execute([$userData['id']]);
    $user = $stmt->fetch();

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'userData' => $user,
        'token' => $token, // Send the new token
        'message' => 'Login successfully'
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error during login.']);
}
?>