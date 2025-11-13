<?php
require_once __DIR__ . '/../config/database.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

// Check if audio file was uploaded
if (!isset($_FILES['audio'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No audio file provided']);
    exit();
}

$audioFile = $_FILES['audio'];

// Validate MIME type (accept only audio files)
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $audioFile['tmp_name']);
finfo_close($finfo);

if (strpos($mimeType, 'audio/') !== 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid file type. Only audio files are allowed.']);
    exit();
}

// Get Deepgram API key
$deepgramApiKey = getenv('DEEPGRAM_API_KEY') ?: '';

if (empty($deepgramApiKey)) {
    http_response_code(500);
    echo json_encode(['error' => 'Deepgram API key not configured. Please set DEEPGRAM_API_KEY in your environment.']);
    exit();
}

try {
    // Read audio file
    $audioData = file_get_contents($audioFile['tmp_name']);
    
    // Transcribe with Deepgram
    $deepgramUrl = 'https://api.deepgram.com/v1/listen?model=nova-2&smart_format=true&detect_language=true';
    
    $ch = curl_init($deepgramUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $audioData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Token ' . $deepgramApiKey,
        'Content-Type: ' . $mimeType
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        http_response_code(500);
        echo json_encode(['error' => 'Deepgram transcription failed: ' . $response]);
        exit();
    }
    
    $deepgramResult = json_decode($response, true);
    $transcript = $deepgramResult['results']['channels'][0]['alternatives'][0]['transcript'] ?? '';
    $detectedLanguage = $deepgramResult['results']['channels'][0]['detected_language'] ?? 'en';
    
    if (empty($transcript)) {
        http_response_code(500);
        echo json_encode(['error' => 'No speech detected in audio']);
        exit();
    }
    
    // If already English, return as is
    if ($detectedLanguage === 'en') {
        echo json_encode([
            'text' => $transcript,
            'originalText' => $transcript,
            'originalLanguage' => $detectedLanguage,
            'englishText' => $transcript,
            'translationFallback' => false
        ]);
        exit();
    }
    
    // Translate to English using LibreTranslate
    $translateUrl = 'https://libretranslate.com/translate';
    $translateData = [
        'q' => $transcript,
        'source' => 'auto',
        'target' => 'en',
        'format' => 'text'
    ];
    
    $ch = curl_init($translateUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($translateData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $translateResponse = curl_exec($ch);
    $translateHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($translateHttpCode === 200) {
        $translateResult = json_decode($translateResponse, true);
        $englishText = $translateResult['translatedText'] ?? $transcript;
        
        echo json_encode([
            'text' => $englishText,
            'originalText' => $transcript,
            'originalLanguage' => $detectedLanguage,
            'englishText' => $englishText,
            'translationFallback' => false
        ]);
    } else {
        // Translation failed, use original transcript
        echo json_encode([
            'text' => $transcript,
            'originalText' => $transcript,
            'originalLanguage' => $detectedLanguage,
            'englishText' => $transcript,
            'translationFallback' => true
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Transcription failed: ' . $e->getMessage()]);
}
?>
