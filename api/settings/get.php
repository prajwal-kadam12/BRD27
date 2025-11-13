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

// Get settings for current user
$sql = "SELECT * FROM settings WHERE user_id = ? LIMIT 1";
$stmt = $db->query($sql, [$_SESSION['user_id']]);
$settings = $stmt->fetch();

// If no settings exist, return default values
if (!$settings) {
    $settings = [
        'userId' => $_SESSION['user_id'],
        'companyName' => null,
        'companyLogo' => null,
        'companyAddress' => null,
        'companyPhone' => null,
        'companyEmail' => null
    ];
    echo json_encode($settings);
    exit();
}

// Return with camelCase conversion
jsonResponse($settings);
?>
