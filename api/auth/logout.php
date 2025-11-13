<?php
require_once __DIR__ . '/../config/database.php';

// Destroy session
session_unset();
session_destroy();

echo json_encode(['message' => 'Logged out successfully']);
?>
