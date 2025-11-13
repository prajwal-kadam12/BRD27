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

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
if (!isset($input['name']) || !isset($input['type']) || !isset($input['content'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Name, type, and content are required']);
    exit();
}

$name = trim($input['name']);
$type = strtolower(trim($input['type']));
$content = $input['content'];
$companyName = isset($input['companyName']) ? trim($input['companyName']) : null;
$documentName = isset($input['documentName']) ? trim($input['documentName']) : null;

// Validate document type
$validTypes = ['brd', 'srs', 'sdd', 'po'];
if (!in_array($type, $validTypes)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid document type. Must be: brd, srs, sdd, or po']);
    exit();
}

// Insert document
$sql = "INSERT INTO documents (user_id, name, company_name, document_name, type, content) 
        VALUES (?, ?, ?, ?, ?, ?)";

$stmt = $db->query($sql, [
    $_SESSION['user_id'],
    $name,
    $companyName,
    $documentName,
    $type,
    $content
]);

$documentId = $db->lastInsertId();

// Fetch the created document
$sql = "SELECT * FROM documents WHERE id = ?";
$stmt = $db->query($sql, [$documentId]);
$document = $stmt->fetch();

// Return with camelCase conversion
jsonResponse($document);
?>
