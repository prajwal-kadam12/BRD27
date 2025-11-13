<?php
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$db = new Database();

// Get current user data
$sql = "SELECT id, username, email, role, created_at FROM users WHERE id = ? LIMIT 1";
$stmt = $db->query($sql, [$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'User not found']);
    exit();
}

echo json_encode(['user' => $user]);
?>
