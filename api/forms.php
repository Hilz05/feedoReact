<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Safe output
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

// Trim and cap the length of text typed by a visitor
function clean($value, $max) { return mb_substr(trim((string)$value), 0, $max); }

function redirect($path) { header('Location: ' . BASE . $path); exit; }

// CSRF protection: stops other websites from submitting our forms
function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_ok() {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// Small error message under a field
function field_error($errors, $key) {
    return isset($errors[$key]) ? '<span class="field-error">' . e($errors[$key]) . '</span>' : '';
}

// Save an uploaded file. Returns the stored file name, or null (and sets $error).
function save_attachment($file, &$error) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) { return null; }
    if ($file['error'] !== UPLOAD_ERR_OK) { $error = 'The file could not be uploaded. Please try again.'; return null; }
    if ($file['size'] > 5 * 1024 * 1024)  { $error = 'The file is larger than 5 MB.'; return null; }

    $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        $error = 'Allowed file types: PDF, Word, Excel, JPG, PNG.';
        return null;
    }

    $dir = __DIR__ . '/../uploads/';
    if (!is_dir($dir)) { mkdir($dir, 0755, true); }

    $name = bin2hex(random_bytes(8)) . '.' . $ext;   // random name, original name is never used
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        $error = 'The file could not be saved. Please try again.';
        return null;
    }
    return $name;
}

// Save one enquiry (contact message)
function save_enquiry($d) {
    $stmt = db()->prepare(
        "INSERT INTO enquiries (type, company, name, email, phone, service, message, attachment, ip)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $d['type'],
        $d['company']    ?? null,
        $d['name']       ?? null,
        $d['email'],
        $d['phone']      ?? null,
        $d['service']    ?? null,
        $d['message'],
        $d['attachment'] ?? null,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
    return (int) db()->lastInsertId();
}