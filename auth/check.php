<?php
// auth/check.php
// This controller verifies the user's status by relying on the middleware.

// 1. Include the necessary files (path correction applied: we assume 'auth' is at the same level as 'db_connect')
require 'db_connect.php'; 
require 'middleware/auth_check.php'; // 👈 THIS FILE HANDLES ALL AUTHENTICATION CHECKS

// If execution reaches this line, it means:
// 1. A valid token was present in the request.
// 2. The token was correctly parsed.
// 3. A matching user was found in the database.
// 4. The middleware successfully set the global variable $authUser.

// Since the middleware already did the heavy lifting, the controller just returns the result.
http_response_code(200);
echo json_encode(['success' => true, 'user' => $authUser]);
// $authUser is provided by the included middleware.
?>