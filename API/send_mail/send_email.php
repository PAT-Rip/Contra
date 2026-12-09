<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendEmail(array $toAddresses, array $ccAddresses, string $subject, string $bodyHtml): array
{
    $cfg = require __DIR__ . '/mailer_config.php';

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $cfg['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $cfg['smtp_username'];
        $mail->Password   = $cfg['smtp_password'];
        $mail->SMTPSecure = $cfg['smtp_secure'];
        $mail->Port       = $cfg['smtp_port'];
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($cfg['from_email'], $cfg['from_name']);

        foreach ($toAddresses as $addr) {
            $addr = trim($addr);
            if ($addr !== '') {
                $mail->addAddress($addr);
            }
        }

        foreach ($ccAddresses as $addr) {
            $addr = trim($addr);
            if ($addr !== '') {
                $mail->addCC($addr);
            }
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $bodyHtml;
        $mail->AltBody = strip_tags($bodyHtml);

        $mail->send();
        return ['success' => true, 'message' => 'Email berhasil dikirim.'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $mail->ErrorInfo];
    }
}
