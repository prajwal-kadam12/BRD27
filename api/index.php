<?php
/**
 * ReqGen PHP API Index
 * This file provides API information and status
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'name' => 'ReqGen PHP API',
    'version' => '1.0.0',
    'status' => 'running',
    'message' => 'ReqGen PHP Backend is operational',
    'endpoints' => [
        'auth' => [
            'POST /api/auth/login.php',
            'POST /api/auth/logout.php',
            'GET /api/auth/check.php'
        ],
        'documents' => [
            'GET /api/documents/list.php',
            'POST /api/documents/create.php',
            'PATCH /api/documents/update.php/{id}',
            'DELETE /api/documents/delete.php/{id}'
        ],
        'settings' => [
            'GET /api/settings/get.php',
            'POST /api/settings/update.php'
        ],
        'email' => [
            'POST /api/email/send.php'
        ],
        'ai' => [
            'POST /api/transcribe/transcribe.php',
            'POST /api/refine/refine.php'
        ]
    ],
    'database' => [
        'type' => 'MySQL',
        'host' => 'localhost (XAMPP)',
        'name' => 'reqgen_db'
    ]
], JSON_PRETTY_PRINT);
?>
