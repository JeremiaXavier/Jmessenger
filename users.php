<?php
// api/messages/users.php

// 1. Setup and Auth Check
require './db_connect.php'; 
require './middleware/auth.php'; // Includes session_start() and sets $myId

try {
    // 2. Get all users except the logged-in user
    $stmt = $pdo->prepare("SELECT id, email, fullName, profilePic, bio FROM Users WHERE id != ?");
    $stmt->execute([$myId]);
    $filteredUsers = $stmt->fetchAll();

    $unseenMessages = [];

    // 3. Loop through users to count unseen messages (MongoDB style)
    // NOTE: A more efficient SQL solution would use a JOIN and GROUP BY
    foreach ($filteredUsers as $user) {
        $countStmt = $pdo->prepare("
            SELECT COUNT(id) AS count 
            FROM Messages 
            WHERE senderId = ? AND receiverId = ? AND seen = FALSE
        ");
        $countStmt->execute([$user['id'], $myId]);
        $count = $countStmt->fetchColumn();

        if ($count > 0) {
            // Using the user ID as the key (like MongoDB _id)
            $unseenMessages[$user['id']] = (int)$count; 
        }
    }

    http_response_code(200);
    echo json_encode(['success' => true, 'users' => $filteredUsers, 'unseenMessages' => $unseenMessages]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>