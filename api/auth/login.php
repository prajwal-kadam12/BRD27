<?php
require_once __DIR__ . '/../config/database.php';

$db = new Database();

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Accept both email and username for compatibility with frontend
$identifier = $input['email'] ?? $input['username'] ?? null;
$password = $input['password'] ?? null;
$requestedRole = $input['role'] ?? null;

if (!$identifier || !$password) {
    http_response_code(400);
    echo json_encode(['error' => 'Email/username and password are required']);
    exit();
}

// Query user by email or username
$sql = "SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1";
$stmt = $db->query($sql, [$identifier, $identifier]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid credentials']);
    exit();
}

// Verify password
if (!password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid credentials']);
    exit();
}

// Verify role matches if provided
if ($requestedRole && $user['role'] !== $requestedRole) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid role for this user']);
    exit();
}

// Store user info in session
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['role'] = $user['role'];

// Return user data in format expected by frontend
echo json_encode([
    'success' => true,
    'user' => [
        'id' => $user['id'],
        'name' => $user['username'],
        'email' => $user['email'],
        'role' => $user['role']
    ]
]);
?>
