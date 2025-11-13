<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$db = new Database();

// Get all documents for current user
$sql = "SELECT * FROM documents WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $db->query($sql, [$_SESSION['user_id']]);
$documents = $stmt->fetchAll();

// Return with camelCase conversion
jsonResponse($documents);
?>
