<?php
require_once __DIR__ . '/config.php';

// Email the FEEDO team. Returns true if sent, false if not (the enquiry is already saved either way).
function notify_team($subject, $body, $replyTo = null) {
    if (MAIL_USER === '' || MAIL_APP_PASSWORD === '') { return false; }

    $src = __DIR__ . '/PHPMailer/src/';
    if (!is_file($src . 'PHPMailer.php')) { return false; }
    require_once $src . 'Exception.php';
    require_once $src . 'PHPMailer.php';
    require_once $src . 'SMTP.php';

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_APP_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_USER, SITE_NAME);
        $mail->addAddress(NOTIFY_EMAIL);
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) { $mail->addReplyTo($replyTo); }

        $mail->Subject = str_replace(["\r", "\n"], ' ', $subject);   // no line breaks in the subject
        $mail->Body    = $body;
        $mail->send();
        return true;
    } catch (Throwable $e) {
        return false;
    }
}