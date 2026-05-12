<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);

define('SMTP_USER', getenv('SMTP_USER'));
define('SMTP_PASS', getenv('SMTP_PASS'));
define('SMTP_FROM', getenv('SMTP_FROM'));
define('SMTP_FROM_NAME', 'IS351 Security Lab');

function sendOtpEmail(string $toEmail, string $toName, string $otp): bool {

    $mail = new PHPMailer(true);

    try {

        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;

        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);

        $mail->Subject = 'Your IS351 Login Verification Code';

        $mail->Body = "
            <h2>IS351 Security Lab</h2>
            <p>Hello <strong>$toName</strong>,</p>
            <p>Your one-time login code is:</p>
            <h1 style='letter-spacing:8px;'>$otp</h1>
            <p>This code expires in 10 minutes.</p>
        ";

        $mail->AltBody = "Your OTP code is: $otp";

        $mail->send();

        return true;

    } catch (Exception $e) {

    echo 'Mailer Error: ' . $mail->ErrorInfo;
    return false;
}
}
?>