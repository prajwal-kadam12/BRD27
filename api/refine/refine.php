<?php
require_once __DIR__ . '/../config/database.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
if (!isset($input['content']) || !isset($input['type'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Content and document type are required']);
    exit();
}

$content = trim($input['content']);
$type = strtoupper(trim($input['type']));

// Get OpenAI API key
$openaiApiKey = getenv('OPENAI_API_KEY') ?: '';

if (empty($openaiApiKey)) {
    http_response_code(500);
    echo json_encode(['error' => 'OpenAI API key not configured. Please set OPENAI_API_KEY in your environment.']);
    exit();
}

// Map document types to full names
$typeNames = [
    'BRD' => 'Business Requirements Document',
    'SRS' => 'Software Requirements Specification',
    'SDD' => 'System Design Document',
    'PO' => 'Purchase Order'
];

$typeName = $typeNames[$type] ?? $type;

// Create AI prompt
$prompt = "You are a professional technical writer. Refine and enhance the following content into a professional {$typeName}. 

Maintain all key information and requirements, but:
- Organize it with clear sections and headings
- Use professional business language
- Add structure and formatting
- Ensure clarity and completeness
- Keep it concise but comprehensive

Original content:
{$content}

Please provide the refined document in clean, professional format.";

try {
    // Call OpenAI API
    $openaiUrl = 'https://api.openai.com/v1/chat/completions';
    
    $requestData = [
        'model' => 'gpt-3.5-turbo',
        'messages' => [
            [
                'role' => 'system',
                'content' => 'You are a professional technical writer specializing in business and technical documentation.'
            ],
            [
                'role' => 'user',
                'content' => $prompt
            ]
        ],
        'temperature' => 0.7,
        'max_tokens' => 2000
    ];
    
    $ch = curl_init($openaiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $openaiApiKey,
        'Content-Type: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        $errorData = json_decode($response, true);
        $errorMessage = $errorData['error']['message'] ?? 'OpenAI API request failed';
        
        http_response_code(500);
        echo json_encode(['error' => 'AI refinement failed: ' . $errorMessage]);
        exit();
    }
    
    $result = json_decode($response, true);
    $refinedContent = $result['choices'][0]['message']['content'] ?? '';
    
    if (empty($refinedContent)) {
        http_response_code(500);
        echo json_encode(['error' => 'No refined content generated']);
        exit();
    }
    
    echo json_encode([
        'refinedContent' => $refinedContent,
        'success' => true
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'AI refinement failed: ' . $e->getMessage()]);
}
?>
