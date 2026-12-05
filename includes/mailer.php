<?php
// Sends verification email through PHPMailer SMTP when Composer dependencies are installed.
// A PHP mail() fallback is provided, but local XAMPP/LAMPP usually needs SMTP configured.
function send_verification_email(string $to, string $name, string $token): bool
{
    $url = APP_URL . '/auth/verify-email.php?token=' . urlencode($token);
    $subject = 'Verify your PSU Asingan Alumni account';
    $html = '<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#172d39">'
        . '<h2>Verify your email address</h2><p>Hello ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
        . '<p>Thank you for registering with the PSU Asingan Alumni Tracking System. Click the button below to verify your email address.</p>'
        . '<p><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" style="background:#172d39;color:white;padding:13px 20px;text-decoration:none;border-radius:6px;display:inline-block">Verify My Email</a></p>'
        . '<p>If the button does not work, copy this link into your browser:<br>' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p>This link expires in 24 hours. If you did not create this account, ignore this email.</p>'
        . '<p>PSU Asingan Campus<br>Alumni Tracking System</p></div>';
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
        if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            try {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = SMTP_HOST;
                $mail->SMTPAuth = true;
                $mail->Username = SMTP_USER;
                $mail->Password = SMTP_PASS;
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = SMTP_PORT;
                $mail->CharSet = 'UTF-8';
                $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                $mail->addAddress($to, $name);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body = $html;
                $mail->AltBody = "Verify your PSU Asingan Alumni account: $url";
                return $mail->send();
            } catch (Throwable $e) {
                error_log('Verification email failed: ' . $e->getMessage());
                return false;
            }
        }
    }
    $headers = "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\nFrom: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">\r\n";
    return @mail($to, $subject, $html, $headers);
}
