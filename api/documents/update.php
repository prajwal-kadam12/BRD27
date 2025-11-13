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

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Check if document exists and belongs to user
$sql = "SELECT * FROM documents WHERE id = ? AND user_id = ?";
$stmt = $db->query($sql, [$documentId, $_SESSION['user_id']]);
$document = $stmt->fetch();

if (!$document) {
    http_response_code(404);
    echo json_encode(['error' => 'Document not found']);
    exit();
}

// Update fields if provided
$name = isset($input['name']) ? trim($input['name']) : $document['name'];
$companyName = isset($input['companyName']) ? trim($input['companyName']) : $document['company_name'];
$documentName = isset($input['documentName']) ? trim($input['documentName']) : $document['document_name'];
$content = isset($input['content']) ? $input['content'] : $document['content'];

// Update document
$sql = "UPDATE documents 
        SET name = ?, company_name = ?, document_name = ?, content = ?, updated_at = CURRENT_TIMESTAMP
        WHERE id = ? AND user_id = ?";

$stmt = $db->query($sql, [
    $name,
    $companyName,
    $documentName,
    $content,
    $documentId,
    $_SESSION['user_id']
]);

// Fetch updated document
$sql = "SELECT * FROM documents WHERE id = ?";
$stmt = $db->query($sql, [$documentId]);
$updatedDocument = $stmt->fetch();

// Return with camelCase conversion
jsonResponse($updatedDocument);
?>
