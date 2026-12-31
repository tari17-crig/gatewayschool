<?php
/**
 * Ernest Gateway Education Services - Admission Form Processor
 * Handles student enrollment submissions, validation, Supabase persistence,
 * and transactional email notifications.
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);

// Include Supabase REST configuration, InquiryManager, and Mailer
require_once __DIR__ . '/supabase_rest_config.php';
require_once __DIR__ . '/admin/models/InquiryManager.php';
require_once __DIR__ . '/mailer.php';

// Detect if this is an AJAX / JSON request
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

function sendAdmissionResponse(bool $success, string $message, int $statusCode = 200, bool $isAjax = false, ?string $redirect = null) {
    http_response_code($statusCode);
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success'  => $success,
            'message'  => $message,
            'redirect' => $redirect
        ]);
        exit();
    } else {
        if ($success) {
            header("Location: " . ($redirect ?: 'admission-thank-you.html'));
            exit();
        } else {
            // For standard browser submission with error, display clean error with link back
            echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Submission Error</title>";
            echo "<style>body{font-family:sans-serif;padding:40px;line-height:1.6;background:#f9f9f9;} .box{max-width:550px;margin:auto;background:#fff;padding:30px;border-radius:8px;border:1px solid #ddd;} .err{color:#c62828;} a{color:#2e7d32;text-decoration:none;font-weight:bold;}</style></head><body>";
            echo "<div class='box'><h2 class='err'>Submission Failed</h2><p>" . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . "</p><p><a href='addmission.html'>&larr; Return to Admission Form</a></p></div></body></html>";
            exit();
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    if ($isAjax) {
        sendAdmissionResponse(false, 'Method not allowed. Please use POST.', 405, true);
    } else {
        header("Location: addmission.html");
        exit();
    }
}

// Retrieve form inputs
$rawInput = [];
if (!empty($GLOBALS['__mock_raw_input'])) {
    $rawInput = json_decode($GLOBALS['__mock_raw_input'], true) ?: [];
} elseif (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
    $body = file_get_contents('php://input');
    $rawInput = json_decode($body, true) ?: [];
}

$input = !empty($rawInput) ? $rawInput : $_POST;

$surname      = isset($input['surname']) ? trim((string)$input['surname']) : '';
$firstname    = isset($input['firstname']) ? trim((string)$input['firstname']) : '';
$dateofbirth  = !empty($input['dateofbirth']) ? trim((string)$input['dateofbirth']) : null;
$age          = isset($input['age']) && $input['age'] !== '' ? (int)$input['age'] : null;
$classapplied = isset($input['classapplied']) ? trim((string)$input['classapplied']) : '';
$formerschool = isset($input['formerschool']) ? trim((string)$input['formerschool']) : '';
$parentname   = isset($input['parentname']) ? trim((string)$input['parentname']) : '';
$nationality  = isset($input['nationality']) ? trim((string)$input['nationality']) : '';
$phone        = isset($input['phone']) ? trim((string)$input['phone']) : '';
$email        = isset($input['email']) ? trim((string)$input['email']) : '';
$message      = isset($input['message']) ? trim((string)$input['message']) : '';

// Validation
$errors = [];

if (empty($surname)) {
    $errors[] = 'Student surname is required.';
}
if (empty($firstname)) {
    $errors[] = 'Student first name is required.';
}
if (empty($phone)) {
    $errors[] = 'Contact phone number is required.';
} elseif (!preg_match('/^[+0-9\s\-()]{7,25}$/', $phone)) {
    $errors[] = 'Please provide a valid phone number.';
}
if (empty($email)) {
    $errors[] = 'Parent/Guardian email address is required.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please provide a valid email address.';
}
if (empty($classapplied)) {
    $errors[] = 'Please select the class applied for.';
}
if ($age !== null && ($age < 1 || $age > 25)) {
    $errors[] = 'Age must be between 1 and 25 years.';
}

if (!empty($errors)) {
    sendAdmissionResponse(false, implode(' ', $errors), 400, $isAjax);
}

$data = [
    'surname'         => $surname,
    'firstname'       => $firstname,
    'dateofbirth'     => $dateofbirth,
    'age'             => $age,
    'classapplied'    => $classapplied,
    'formerschool'    => $formerschool,
    'parentname'      => $parentname ?: ($surname . ' Family'),
    'nationality'     => $nationality,
    'phone'           => $phone,
    'email'           => strtolower($email),
    'message'         => $message,
    'submission_date' => date('c'),
    'status'          => 'pending'
];

// Persist in local storage and Supabase
$inquiryManager = new InquiryManager();
$recordResult = $inquiryManager->recordAdmission($data);

// Dispatch transactional emails non-blockingly
try {
    send_admission_confirmation($data);
    send_admission_admin_alert($data);
} catch (Throwable $e) {
    error_log("Non-blocking admission mail dispatch error: " . $e->getMessage());
}

sendAdmissionResponse(true, 'Application successfully submitted!', 200, $isAjax, 'admission-thank-you.html');
