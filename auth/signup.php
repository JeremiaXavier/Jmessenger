<?php
// auth/signup.php
require 'db_connect.php'; 

// 1. Get JSON body data
$data = json_decode(file_get_contents('php://input'), true);

$fullName = $data['username'] ?? null;
$email = $data['email'] ?? null;
$password = $data['password'] ?? null;
$bio = $data['bio'] ?? null;

// Validation check
if (!$fullName) {
    http_response_code(400); 
    echo json_encode(['success' => false, 'message' => 'Full name is required.']);
    exit;
}
if (!$email) {
    http_response_code(400); 
    echo json_encode(['success' => false, 'message' => 'Email address is required.']);
    exit;
}
if (strlen($password) < 6) {
    http_response_code(400); 
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long.']);
    exit;
}
try {
    // 2. Check for existing user (Account Already Exists)
    $stmt = $pdo->prepare("SELECT id FROM Users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409); 
        echo json_encode(['success' => false, 'message' => 'Account Already Exists']);
        exit;
    }

    // 3. Hash the password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // 4. Create New User
    $stmt = $pdo->prepare("INSERT INTO Users (fullName, email, password, bio) VALUES (?, ?, ?, ?)");
    $stmt->execute([$fullName, $email, $hashedPassword, $bio]);
    $newUserId = $pdo->lastInsertId();

    // 5. Generate Token (!!! PLACEHOLDER !!!)
    $token = "RAW_PHP_JWT_TOKEN_FOR_USER_" . $newUserId; 
    
    // Fetch the new user data (excluding password) to return
    $stmt = $pdo->prepare("SELECT id, fullName, email, bio, profilePic FROM Users WHERE id = ?");
    $stmt->execute([$newUserId]);
    $newUser = $stmt->fetch();
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'userData' => $newUser,
        'token' => $token,
        'message' => 'Account created successfully'
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error during signup.']);
}
?>