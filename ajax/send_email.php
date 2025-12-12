<?php
// ajax/send_email.php

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

include('../inc/lib.php');
$ttl = new TTL_Library();
$requestData = $_POST;

// Helper: detect caller host (subdomain/domain that triggered this script)
$callerHost = null;
if (!empty($_SERVER['HTTP_ORIGIN'])) {
    $callerHost = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
} elseif (!empty($_SERVER['HTTP_REFERER'])) {
    $callerHost = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST);
}

// For debugging (optional - you can comment this out in production)
error_log('send_email.php called from host: ' . ($callerHost ?? 'unknown'));

$isDocketCRM   = ($callerHost === 'docket.ttlholidays.com');                // your CRM
$isAuMarketing = ($callerHost === 'ttlholidays.com.au' || $callerHost === 'www.ttlholidays.com.au');

// Ensure required fields are present
if (isset($requestData['subject'], $requestData['body'])) {

    $subject = $requestData['subject'];
    $body    = $requestData['body'];

    /**
     * DEFAULTS (for other sites, especially ttlholidays.com.au)
     * ------------------------------------------------------------------
     * These mimic your existing, hard-coded behavior so nothing breaks.
     */
    $from      = 'itsupport@ttlholidays.com';
    $from_name = 'TTL Holidays';
    $to        = ['support@ttlholidays.com.au'];

    /**
     * SPECIAL CASE: DOCKET (CRM / Leave System)
     * ------------------------------------------------------------------
     * If the request is coming from docket.ttlholidays.com,
     * we use the dynamic from_email / to_email sent in the request.
     */
    if ($isDocketCRM) {
        if (
            !isset($requestData['from_email'], $requestData['to_email'])
        ) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Missing from_email or to_email for docket.ttlholidays.com'
            ]);
            exit;
        }

        $from      = $requestData['from_email'];   // expected to be a string
        $from_name = 'TTL Holidays';               // can also come from request if needed
        $to        = $requestData['to_email'];     // can be array or string
    }

    // Initialize PHPMailer
    $mail = new PHPMailer(true);

    try {
        // SMTP configuration (Gmail)
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'itsupport@ttlholidays.com';      // Gmail account
        $mail->Password   = 'xdfjvwpnhjfibmmm';               // App password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;      // 'ssl'
        $mail->Port       = 465;

        // From: always the authenticated SMTP user for Gmail
        $mail->setFrom('itsupport@ttlholidays.com', 'TTL Holidays');

        // Reply-To: use the "from" address we decided above (if valid)
        if (!empty($from) && filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($from, $from_name);
        }

        // ---- Handle recipients ($to can be array OR string) ----
        if (is_array($to)) {
            foreach ($to as $email) {
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $mail->addAddress($email);
                }
            }
        } else {
            // If a single email string or comma-separated list is passed
            if (is_string($to) && strpos($to, ',') !== false) {
                $parts = explode(',', $to);
                foreach ($parts as $email) {
                    $email = trim($email);
                    if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $mail->addAddress($email);
                    }
                }
            } else {
                // Single address
                if (filter_var($to, FILTER_VALIDATE_EMAIL)) {
                    $mail->addAddress($to);
                } else {
                    throw new Exception('Recipient email is not valid: ' . $to);
                }
            }
        }

        // Set email subject and body
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);

        // Send the email
        if ($mail->send()) {
            echo json_encode(['status' => 'success', 'message' => 'Email sent successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Email could not be sent.']);
        }
    } catch (Exception $e) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Mailer Error: ' . $mail->ErrorInfo . ' | ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Missing required email fields (subject/body).']);
}
