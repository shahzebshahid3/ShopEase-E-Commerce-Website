<?php
// ============================================================
// ShopEase AI — Mailer Utility Wrapper
// ============================================================

class ShopEaseMailer {
    public static function send(string $to, string $subject, string $bodyHtml, string $bodyText = ''): bool {
        // Attempt to load PHPMailer if vendor exists
        $phpmailerPath = __DIR__ . '/../vendor/phpmailer/phpmailer/src/PHPMailer.php';
        $smtpPath = __DIR__ . '/../vendor/phpmailer/phpmailer/src/SMTP.php';
        $exceptionPath = __DIR__ . '/../vendor/phpmailer/phpmailer/src/Exception.php';

        $sent = false;
        $errorMessage = null;

        if (file_exists($phpmailerPath) && file_exists($smtpPath) && file_exists($exceptionPath)) {
            require_once $exceptionPath;
            require_once $phpmailerPath;
            require_once $smtpPath;

            $mail = new PHPMailer\PHPMailer\PHPMailer(true);

            try {
                // Server settings — Gmail SMTP
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'shopeasesep@gmail.com';
                $mail->Password   = 'gcas ujpa mqes jqui';
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                // Recipients
                $mail->setFrom('shopeasesep@gmail.com', 'ShopEase Admin');
                $mail->addAddress($to);

                // Content
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body    = $bodyHtml;
                $mail->AltBody = $bodyText ?: strip_tags($bodyHtml);

                $sent = $mail->send();
            } catch (Exception $e) {
                $errorMessage = "PHPMailer Exception: " . $e->getMessage();
                // Fallback to PHP native mail()
                $sent = self::sendNativeMail($to, $subject, $bodyHtml);
                if (!$sent) {
                    $errorMessage .= " | Native mail() fallback also failed.";
                }
            }
        } else {
            // Fallback to PHP native mail()
            $sent = self::sendNativeMail($to, $subject, $bodyHtml);
            if (!$sent) {
                $errorMessage = "Native mail() failed (PHPMailer not available).";
            }
        }

        // Log to database email_logs table
        try {
            global $pdo;
            if (isset($pdo)) {
                $stmt = $pdo->prepare("INSERT INTO email_logs (recipient, subject, body, status, error_message) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $to,
                    $subject,
                    $bodyHtml,
                    $sent ? 'success' : 'failed',
                    $errorMessage
                ]);
            }
        } catch (PDOException $logEx) {
            error_log("Failed to write email log to database: " . $logEx->getMessage());
        }

        return $sent;
    }

    private static function sendNativeMail(string $to, string $subject, string $bodyHtml): bool {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=utf-8\r\n";
        $headers .= "From: ShopEase Admin <shopeasesep@gmail.com>\r\n";
        
        // Suppress errors during local testing since mail() usually fails on localhost unless configured
        return @mail($to, $subject, $bodyHtml, $headers);
    }
}
