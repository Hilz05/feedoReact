<?php
// Contact form. GET returns the security token, POST saves the message.
require_once __DIR__ . '/forms.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/respond.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    send_json(['csrf' => csrf_token()]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['form_type'] ?? '') !== 'contact') {
    send_json(['ok' => false], 400);
}
if (!csrf_ok()) {
    send_json(['ok' => false, 'errors' => ['form' => 'Your session expired. Please reload the page and try again.']]);
}
if (!empty($_POST['website'])) {
    send_json(['ok' => true]);   // hidden trap field: only spam bots fill it in
}

$name    = clean($_POST['name'] ?? '', 100);
$email   = clean($_POST['email'] ?? '', 150);
$phone   = clean($_POST['phone'] ?? '', 30);
$message = clean($_POST['message'] ?? '', 3000);

$errors = [];
if ($name === '')                               { $errors['name']    = 'Enter your name.'; }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors['email']   = 'Enter a valid email address.'; }
if (mb_strlen($message) < 10)                   { $errors['message'] = 'Write your message (at least 10 characters).'; }

if ($errors) {
    send_json(['ok' => false, 'errors' => $errors, 'values' => compact('name', 'email', 'phone', 'message')]);
}

try {
    $id = save_enquiry([
        'type'    => 'contact',
        'name'    => $name,
        'email'   => $email,
        'phone'   => $phone,
        'message' => $message,
    ]);
    notify_team(
        "New contact message #$id from " . $name,
        "Name: $name\nEmail: $email\nPhone: $phone\n\nMessage:\n$message\n",
        $email
    );
    send_json(['ok' => true]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    send_json(['ok' => false, 'errors' => ['form' => 'We could not save your message. Please try again or call us.']]);
}
