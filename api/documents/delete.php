<?php
require_once __DIR__ . '/../config/database.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$db = new Database();

// Get document ID from query parameter or path
$documentId = $_GET['id'] ?? null;
if (!$documentId && isset($_SERVER['PATH_INFO'])) {
    $pathParts = explode('/', trim($_SERVER['PATH_INFO'], '/'));
    $documentId = end($pathParts);
}
if (!$documentId) {
    http_response_code(400);
    echo json_encode(['error' => 'Document ID required']);
    exit();
}

// Check if document exists and belongs to user
$sql = "SELECT * FROM documents WHERE id = ? AND user_id = ?";
$stmt = $db->query($sql, [$documentId, $_SESSION['user_id']]);
$document = $stmt->fetch();

if (!$document) {
    http_response_code(404);
    echo json_encode(['error' => 'Document not found']);
    exit();
}

// Delete document
$sql = "DELETE FROM documents WHERE id = ? AND user_id = ?";
$stmt = $db->query($sql, [$documentId, $_SESSION['user_id']]);

echo json_encode(['message' => 'Document deleted successfully']);
?>
