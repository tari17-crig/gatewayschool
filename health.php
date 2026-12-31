<?php

/**
 * Ernest Gateway Education Services - Container & Service Health Check Endpoint
 *
 * Lightweight, zero-dependency health probe responding to HTTP GET and HEAD requests.
 * Used by Render and Docker container orchestrators to verify application liveness and readiness.
 */

// Only allow GET, HEAD, or CLI execution
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'GET' && $method !== 'HEAD' && php_sapi_name() !== 'cli') {
    if (!headers_sent()) {
        http_response_code(405);
        header('Content-Type: application/json; charset=UTF-8');
    }
    echo json_encode([
        'status'  => 'error',
        'message' => 'Method Not Allowed'
    ]);
    if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
        exit;
    }
    return;
}

// Load .env if present and environment variables are not already set
$envPath = __DIR__ . '/.env';
if (file_exists($envPath) && is_readable($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if ((substr($value, 0, 1) === '"' && substr($value, -1) === '"') ||
                (substr($value, 0, 1) === "'" && substr($value, -1) === "'")) {
                $value = substr($value, 1, -1);
            }
            if (getenv($key) === false) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
}

// Check PHP runtime version and required core extensions
$phpVersion = PHP_VERSION;
$requiredExtensions = ['curl', 'json', 'mbstring'];
$recommendedExtensions = ['fileinfo', 'openssl'];
$missingExtensions = [];

foreach ($requiredExtensions as $ext) {
    if (!extension_loaded($ext)) {
        $missingExtensions[] = $ext;
    }
}

// Check storage directory writability for data/ and assets/images/uploads
$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0775, true);
}
$dataDirWritable = is_dir($dataDir) ? is_writable($dataDir) : is_writable(__DIR__);

$uploadsDir = __DIR__ . '/assets/images/uploads';
if (!is_dir($uploadsDir)) {
    @mkdir($uploadsDir, 0775, true);
}
$uploadsDirWritable = is_dir($uploadsDir) ? is_writable($uploadsDir) : is_writable(__DIR__);

// Check presence of Supabase configuration without exposing sensitive secrets
$supabaseUrl = getenv('SUPABASE_URL') ?: ($_ENV['SUPABASE_URL'] ?? ($_SERVER['SUPABASE_URL'] ?? ''));
$supabaseKey = getenv('SUPABASE_SERVICE_ROLE_KEY')
    ?: (getenv('SUPABASE_KEY')
    ?: ($_ENV['SUPABASE_SERVICE_ROLE_KEY'] ?? ($_ENV['SUPABASE_KEY'] ?? ($_SERVER['SUPABASE_KEY'] ?? ''))));

$supabaseConfigured = (!empty(trim((string)$supabaseUrl)) && !empty(trim((string)$supabaseKey)));

// Assemble health check payload
$isHealthy = empty($missingExtensions);
$statusCode = $isHealthy ? 200 : 503;

if (!headers_sent()) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
}

$response = [
    'status'      => $isHealthy ? 'healthy' : 'unhealthy',
    'service'     => 'gateway-education-services',
    'timestamp'   => date('c'),
    'php_version' => $phpVersion,
    'checks'      => [
        'php_engine'          => 'ok',
        'curl_extension'      => extension_loaded('curl'),
        'json_extension'      => extension_loaded('json'),
        'mbstring_extension'  => extension_loaded('mbstring'),
        'fileinfo_extension'  => extension_loaded('fileinfo'),
        'openssl_extension'   => extension_loaded('openssl'),
        'data_storage'        => $dataDirWritable ? 'writable' : 'read-only',
        'uploads_storage'     => $uploadsDirWritable ? 'writable' : 'read-only',
        'supabase_configured' => $supabaseConfigured
    ]
];

if (!empty($missingExtensions)) {
    $response['missing_extensions'] = $missingExtensions;
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit;
}
