<?php
// Enable error reporting (disable in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// Load dependencies
require_once('../vendor/autoload.php');
require_once('../inc/lib.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Capture POST data
$requestData = $_POST;

// Validate required fields
if (
    empty($requestData['from_email']) ||
    empty($requestData['to_email']) ||
    empty($requestData['subject']) ||
    empty($requestData['body'])
) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required email fields.']);
    exit;
}

$from       = $requestData['from_email'];
$from_name  = "TTL Holidays Pvt. Ltd"; // Fixed sender name
$to         = $requestData['to_email'];
$subject    = $requestData['subject'];
$body       = $requestData['body'];

$mail = new PHPMailer(true);

try {
    // SMTP Configuration
    $mail->isSMTP();
    $mail->Host       = 'smtp.hostinger.com';   // ✅ Replace with your SMTP host
    $mail->SMTPAuth   = true;
    $mail->Username   = 'contact@khaitanunited.in'; // ✅ Your email
    $mail->Password   = 'Stalwar390@!#';           // ✅ Your email password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    // Sender
    $mail->setFrom($from, $from_name);

    // Recipients
    if (is_array($to)) {
        foreach ($to as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $mail->addAddress($email);
            }
        }
    } else {
        throw new Exception('Recipient email must be an array.');
    }

    // Content
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $body;

    // Send Email
    if ($mail->send()) {
        echo json_encode(['status' => 'success', 'message' => 'Email sent successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Email could not be sent.']);
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Mailer Error: ' . $mail->ErrorInfo]);
}
