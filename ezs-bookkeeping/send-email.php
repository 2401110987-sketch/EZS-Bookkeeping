<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // if using Composer

$mail = new PHPMailer(true);

try {

    $mail->SMTPDebug = 2;
    $mail->Debugoutput = 'html';
    
    // Server settings
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'j.nicoletalha@gmail.com';
    $mail->Password   = 'mgfjyahtghgeuoec'; // NOT your normal password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    // Recipients
    $mail->setFrom('j.nicoletalha@gmail.com', 'Jea Nicole Talha');
    $mail->addAddress('j.nicoletalha@gmail.com', 'Jea Nicole Talha');

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Reset Code';
    $mail->Body    = '<b>Hello!</b> This is your reset password code';
    $mail->AltBody = 'Hello! This is a test email.';

    $mail->send();
    echo 'Message has been sent';
} catch (Exception $e) {
    echo "Message could not be sent. Error: {$mail->ErrorInfo}";
}