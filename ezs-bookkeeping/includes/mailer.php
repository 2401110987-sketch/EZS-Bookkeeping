<?php
// includes/mailer.php — EZS Bookkeeping Services
// Sends the password reset code via email using PHP's mail() or SMTP (PHPMailer).
//
// FOR XAMPP (local):
//   Option A — Use a free Gmail SMTP (recommended, always works):
//     1. Enable 2-Step Verification on your Gmail account
//     2. Go to Google Account > Security > App Passwords
//     3. Generate an App Password for "Mail"
//     4. Fill in MAIL_HOST, MAIL_USER, MAIL_PASS below
//
//   Option B — Use Mailtrap (free fake inbox for testing):
//     Sign up at https://mailtrap.io → get SMTP credentials → fill below

// ── Mail configuration ────────────────────────────────────────
define('MAIL_HOST',       'smtp.gmail.com');       // or smtp.mailtrap.io
define('MAIL_PORT',       465);                    // 465 for SSL (often bypasses free host firewalls)
define('MAIL_USER',       'j.nicoletalha@gmail.com'); // ← change this
define('MAIL_PASS',       'xxyp stmc kgqf plqq');    // ← change this (App Password)
define('MAIL_FROM_EMAIL', 'j.nicoletalha@gmail.com'); // ← change this
define('MAIL_FROM_NAME',  'EZS Bookkeeping Services');
define('MAIL_ENCRYPTION', 'ssl');                  // 'ssl' (required for port 465)

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Send the password reset code email.
 * Uses PHPMailer if available, falls back to PHP mail().
 *
 * @param string $toName   Recipient's name
 * @param string $toEmail  Recipient's email
 * @param string $code     6-digit reset code
 * @return bool
 */
function sendResetCode(string $toName, string $toEmail, string $code): bool
{
    $subject = 'Your EZS Password Reset Code';
    $html    = buildResetEmail($toName, $code);
    $plain   = "Your EZS Bookkeeping password reset code is: $code\n\nThis code expires in 15 minutes.\n\nIf you did not request this, please ignore this email.";

    if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
        error_log('vendor/autoload.php not found. Please run composer install.');
        $fallback = true;
        $errorInfo = 'PHPMailer not installed';
    } else {
        require_once __DIR__ . '/../vendor/autoload.php';
        // Attempt 1: SMTP
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host        = MAIL_HOST;
            $mail->SMTPAuth    = true;
            $mail->Username    = MAIL_USER;
            $mail->Password    = MAIL_PASS;
            $mail->SMTPSecure  = MAIL_ENCRYPTION === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port        = MAIL_PORT;
            $mail->CharSet     = 'UTF-8';

            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $plain;

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log('PHPMailer SMTP error: ' . $mail->ErrorInfo);
            
            // Attempt 2: PHP mail() fallback (useful for restricted free hosts)
            try {
                $mail2 = new PHPMailer(true);
                $mail2->isMail();
                $mail2->CharSet = 'UTF-8';
                $mail2->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
                $mail2->addAddress($toEmail, $toName);
                $mail2->isHTML(true);
                $mail2->Subject = $subject;
                $mail2->Body    = $html;
                $mail2->AltBody = $plain;
                
                $mail2->send();
                return true;
            } catch (Exception $e2) {
                error_log('PHPMailer mail() error: ' . $mail2->ErrorInfo);
                $fallback = true;
                $errorInfo = "SMTP Error: {$mail->ErrorInfo} | Mail Error: {$mail2->ErrorInfo}";
            }
        }
    }

    if (isset($fallback) && $fallback) {
        // Fallback for local XAMPP testing without an SMTP server:
        // Write the email code to a text file so the user can proceed.
        $logFile = __DIR__ . '/../latest_email.txt';
        $logContent = "=== DUMMY EMAIL LOG ===\n" .
                      "Time: " . date('Y-m-d H:i:s') . "\n" .
                      "To: $toEmail\n" .
                      "Subject: $subject\n" .
                      "Code: $code\n" .
                      "Error: " . $errorInfo . "\n" .
                      "=======================\n";
        file_put_contents($logFile, $logContent);
        
        // Also log the error to a separate error log file for debugging on the live server
        $errorLogFile = __DIR__ . '/../email_error_log.txt';
        $errorLogContent = "[" . date('Y-m-d H:i:s') . "] Failed to send email to $toEmail. Error: $errorInfo\n";
        file_put_contents($errorLogFile, $errorLogContent, FILE_APPEND);
        
        // If on localhost or local IP, return true so the flow can proceed to verify_code.php
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $isLocalHost = preg_match('/localhost|127\.0\.0\.1|192\.168\.|10\.|::1/i', $host);
        $isLocalEnv = (defined('APP_ENV') && APP_ENV === 'local');
        
        if ($isLocalHost || $isLocalEnv) {
            return true;
        }
        return false;
    }
}

/**
 * Build the HTML email body.
 */
function buildResetEmail(string $name, string $code): string
{
    $digits = str_split($code);
    $boxes  = '';
    foreach ($digits as $d) {
        $boxes .= "<span style='display:inline-block;width:44px;height:52px;line-height:52px;
                   text-align:center;font-size:1.6rem;font-weight:800;
                   background:#f0f7ff;border:2px solid #2e86de;border-radius:8px;
                   color:#0d1b2e;margin:0 4px;letter-spacing:0'>$d</span>";
    }

    return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:'Segoe UI',sans-serif">
  <table width="100%" cellpadding="0" cellspacing="0">
    <tr><td align="center" style="padding:40px 16px">
      <table width="520" cellpadding="0" cellspacing="0"
             style="background:#ffffff;border-radius:16px;overflow:hidden;
                    box-shadow:0 4px 24px rgba(0,0,0,0.1)">

        <!-- Header -->
        <tr>
          <td style="background:linear-gradient(135deg,#0a0a0f 0%,#0d1b2e 60%,#1a3a6e 100%);
                     padding:32px 40px;text-align:center">
            <div style="font-size:1.6rem;font-weight:800;color:#ffffff;letter-spacing:.5px">
              EZS <span style="color:#54a0ff">Bookkeeping</span>
            </div>
            <div style="color:rgba(255,255,255,.6);font-size:.85rem;margin-top:4px">
              Making business easy
            </div>
          </td>
        </tr>

        <!-- Body -->
        <tr>
          <td style="padding:36px 40px">
            <p style="margin:0 0 8px;font-size:1rem;color:#0d1b2e;font-weight:600">
              Hi {$name},
            </p>
            <p style="margin:0 0 24px;font-size:.9rem;color:#475569;line-height:1.6">
              We received a request to reset your EZS Bookkeeping password.
              Enter the code below to continue. This code expires in
              <strong>15 minutes</strong>.
            </p>

            <!-- Code boxes -->
            <div style="text-align:center;margin:28px 0">
              $boxes
            </div>

            <p style="margin:24px 0 0;font-size:.82rem;color:#94a3b8;text-align:center;line-height:1.6">
              If you didn't request a password reset, you can safely ignore this email.<br>
              Your password will not be changed.
            </p>
          </td>
        </tr>

        <!-- Footer -->
        <tr>
          <td style="background:#f8fafc;padding:20px 40px;text-align:center;
                     border-top:1px solid #e2e8f0">
            <p style="margin:0;font-size:.78rem;color:#94a3b8">
              &copy; <?= date('Y') ?> EZS Bookkeeping Services &bull; Making business easy
            </p>
          </td>
        </tr>

      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
}