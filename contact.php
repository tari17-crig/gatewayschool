<?php

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/supabase_rest_config.php';
require_once __DIR__ . '/admin/models/InquiryManager.php';
require_once __DIR__ . '/mailer.php';

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

function respondContact(bool $success, string $message, int $statusCode = 200, bool $isAjax = false)
{
    http_response_code($statusCode);
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => $success, 'message' => $message]);
        exit();
    }
    if ($success) {
        header("Location: contact-thank-you.html");
    } else {
        header("Location: error.html?error=" . urlencode($message));
    }
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: contactus.html", true, 302);
    exit();
}

$input = $_POST;
$contentType = $_SERVER["CONTENT_TYPE"] ?? '';
if (strpos($contentType, 'application/json') !== false) {
    $raw = !empty($GLOBALS['__mock_raw_input']) ? $GLOBALS['__mock_raw_input'] : file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $input = array_merge($input, $decoded);
    }
}

$name    = trim($input['name'] ?? '');
$email   = trim($input['email'] ?? '');
$phone   = trim($input['phone'] ?? '');
$subject = trim($input['subject'] ?? '');
$message = trim($input['message'] ?? '');

$errors = [];
if (empty($name)) {
    $errors[] = 'Name is required.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Valid email is required.';
}
if (empty($message)) {
    $errors[] = 'Message is required.';
}

if (!empty($errors)) {
    respondContact(false, implode(' ', $errors), 400, $isAjax);
}

$data = [
    'name'            => $name,
    'email'           => $email,
    'phone'           => $phone,
    'subject'         => $subject,
    'message'         => $message,
    'submission_date' => date('c'),
    'status'          => 'unread'
];

$inquiryManager = new InquiryManager();
$inquiryManager->recordContact($data);

if (function_exists('send_contact_notification')) {
    send_contact_notification($data);
}

respondContact(true, 'Message sent successfully.', 200, $isAjax);