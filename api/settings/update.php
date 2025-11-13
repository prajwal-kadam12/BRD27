<?php
require_once __DIR__ . '/../config/database.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$db = new Database();

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Check if settings already exist
$sql = "SELECT * FROM settings WHERE user_id = ? LIMIT 1";
$stmt = $db->query($sql, [$_SESSION['user_id']]);
$existing = $stmt->fetch();

$companyName = isset($input['companyName']) ? trim($input['companyName']) : null;
$companyLogo = isset($input['companyLogo']) ? $input['companyLogo'] : null;
$companyAddress = isset($input['companyAddress']) ? trim($input['companyAddress']) : null;
$companyPhone = isset($input['companyPhone']) ? trim($input['companyPhone']) : null;
$companyEmail = isset($input['companyEmail']) ? trim($input['companyEmail']) : null;

if ($existing) {
    // Update existing settings
    $sql = "UPDATE settings 
            SET company_name = ?, company_logo = ?, company_address = ?, 
                company_phone = ?, company_email = ?, updated_at = CURRENT_TIMESTAMP
            WHERE user_id = ?";
    
    $stmt = $db->query($sql, [
        $companyName,
        $companyLogo,
        $companyAddress,
        $companyPhone,
        $companyEmail,
        $_SESSION['user_id']
    ]);
} else {
    // Insert new settings
    $sql = "INSERT INTO settings (user_id, company_name, company_logo, company_address, company_phone, company_email) 
            VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = $db->query($sql, [
        $_SESSION['user_id'],
        $companyName,
        $companyLogo,
        $companyAddress,
        $companyPhone,
        $companyEmail
    ]);
}

// Fetch updated settings
$sql = "SELECT * FROM settings WHERE user_id = ? LIMIT 1";
$stmt = $db->query($sql, [$_SESSION['user_id']]);
$settings = $stmt->fetch();

// Return with camelCase conversion
require_once __DIR__ . '/../helpers/response.php';
jsonResponse($settings);
?>
