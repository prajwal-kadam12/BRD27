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
if (!isset($input['to']) || !isset($input['subject']) || !isset($input['documentHtml'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Recipient, subject, and document HTML are required']);
    exit();
}

$to = trim($input['to']);
$subject = trim($input['subject']);
$message = isset($input['message']) ? trim($input['message']) : '';
$documentHtml = $input['documentHtml'];
$documentName = isset($input['documentName']) ? trim($input['documentName']) : 'Document';

// Load SMTP settings from environment or config
$smtpHost = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
$smtpPort = getenv('SMTP_PORT') ?: 587;
$smtpUser = getenv('SMTP_USER') ?: '';
$smtpPass = getenv('SMTP_PASSWORD') ?: '';
$smtpFrom = getenv('SMTP_FROM_EMAIL') ?: $smtpUser;

if (empty($smtpUser) || empty($smtpPass)) {
    http_response_code(500);
    echo json_encode(['error' => 'SMTP credentials not configured. Please set SMTP_USER and SMTP_PASSWORD in your environment.']);
    exit();
}

// Use PHPMailer for reliable email sending
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';
require_once __DIR__ . '/../vendor/phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

try {
    $mail = new PHPMailer(true);
    
    // SMTP configuration
    $mail->isSMTP();
    $mail->Host = $smtpHost;
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUser;
    $mail->Password = $smtpPass;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $smtpPort;
    
    // Email content
    $mail->setFrom($smtpFrom, 'ReqGen System');
    $mail->addAddress($to);
    $mail->Subject = $subject;
    
    // Create professional email body
    $userMessage = !empty($message) ? "<p>" . nl2br(htmlspecialchars($message)) . "</p>" : "";
    
    $emailBody = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
            .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Document Delivery from ReqGen</h2>
            </div>
            {$userMessage}
            <p>Please find the attached HTML document. You can:</p>
            <ul>
                <li>Open the HTML file in your web browser</li>
                <li>Print to PDF using your browser's print function</li>
                <li>Save it for your records</li>
            </ul>
            <div class='footer'>
                <p>This email was sent from ReqGen Document Management System.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $mail->isHTML(true);
    $mail->Body = $emailBody;
    
    // Attach HTML document
    $mail->addStringAttachment($documentHtml, $documentName . '.html', 'base64', 'text/html');
    
    // Send email
    $mail->send();
    
    echo json_encode([
        'success' => true,
        'message' => 'Email sent successfully to ' . $to
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to send email: ' . $mail->ErrorInfo
    ]);
}
?>
