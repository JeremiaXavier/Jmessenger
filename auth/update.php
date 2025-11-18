<?php
// api/auth/update.php

include 'db_connect.php'; 
// NOTE: Must include the token validation logic here as well to set $userId
require './middleware/auth_check.php'; // Placeholder for token validation script that sets $userId
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$profilePic = $data['profilePic'] ?? null;
$bio = $data['bio'] ?? null;
$fullName = $data['fullName'] ?? null;

$updateFields = [];
$updateValues = [];

try {
    // 1. Handle Cloudinary Upload
    if ($profilePic) {
        // Placeholder for Cloudinary SDK logic
        // $upload = \Cloudinary\Uploader::upload($profilePic);
        // $secure_url = $upload['secure_url'];
        
        $secure_url = "https://new.profile.pic/for_" . $userId; // Placeholder URL
        
        $updateFields[] = "profilePic = ?";
        $updateValues[] = $secure_url;
    }

    // 2. Prepare dynamic update fields
    if ($bio !== null) {
        $updateFields[] = "bio = ?";
        $updateValues[] = $bio;
    }
    if ($fullName !== null) {
        $updateFields[] = "fullName = ?";
        $updateValues[] = $fullName;
    }

    if (empty($updateFields)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No fields provided for update.']);
        exit;
    }

    // 3. Build and execute the dynamic UPDATE query
    $sql = "UPDATE Users SET " . implode(", ", $updateFields) . " WHERE id = ?";
    $updateValues[] = $userId;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($updateValues);

    // 4. Fetch the updated user data
    $stmt = $pdo->prepare("SELECT id, fullName, email, bio, profilePic FROM Users WHERE id = ?");
    $stmt->execute([$userId]);
    $updatedUser = $stmt->fetch();

    http_response_code(200);
    echo json_encode(['success' => true, 'user' => $updatedUser]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>