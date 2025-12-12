<?php
// Include Composer's autoloader
require 'C:\wamp64\www\CRM-TTL\vendor\autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

include('../inc/lib.php');
$ttl = new TTL_Library();
$requestData = $_POST; // Data sent via AJAX

// Ensure required fields are present
if (isset($requestData['from_email'], $requestData['to_email'], $requestData['reply_body'], $requestData['email_id'])) {
    $from = $requestData['from_email'];
    $to = $requestData['to_email'];
    $replyBody = $requestData['reply_body'];
    $emailId = $requestData['email_id']; // ID of the email being replied to

    // Fetch original email details (subject, body, etc.)
    $originalEmail = $ttl->getEmailDetailsById($emailId); // Function to get original email details from the database
    if (!$originalEmail) {
        echo json_encode(['status' => 'error', 'message' => 'Original email not found.']);
        exit;
    }

    // Prepare the reply body by including the original email's body
    $body = "Replying to:<br><br>";
    $body .= "<strong>From:</strong> " . $originalEmail['from_email'] . "<br>";
    $body .= "<strong>Subject:</strong> " . $originalEmail['subject'] . "<br>";
    $body .= "<strong>Date:</strong> " . $originalEmail['date_sent'] . "<br><br>";
    $body .= "<strong>Original Message:</strong><br>" . nl2br($originalEmail['body']) . "<br><br>";
    $body .= "<strong>Reply:</strong><br>" . nl2br($replyBody); // Append the user's reply

    // Modify the subject for the reply (prepend "Re:" to indicate it's a reply)
    $subject = "Re: " . $originalEmail['subject'];

    // Initialize PHPMailer
    $mail = new PHPMailer(true);

    try {
        // SMTP configuration
        $mail->isSMTP();
        $mail->Host = 'smtp.hostinger.com'; // Replace with your SMTP server
        $mail->SMTPAuth = true;
        $mail->Username = 'contact@khaitanunited.in'; // Replace with your email
        $mail->Password = 'Stalwar390@!#'; // Replace with your password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587; // Update with your SMTP port

        // Set email headers and recipients
        $mail->setFrom($from);
        $mail->addAddress($to); // Add recipient email

        // Set email subject and body
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        // Send the email
        if ($mail->send()) {
            echo json_encode(['status' => 'success', 'message' => 'Reply sent successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Reply could not be sent.']);
        }
    } catch (Exception $e) {
        // Handle PHPMailer exceptions
        echo json_encode(['status' => 'error', 'message' => 'Mailer Error: ' . $mail->ErrorInfo]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields for reply.']);
}
?>
