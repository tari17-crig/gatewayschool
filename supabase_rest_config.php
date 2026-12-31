<?php

/**
 * Ernest Gateway Education Services - Supabase REST API Configuration & Helper
 *
 * Works across all hosting environments via cURL and standard HTTP REST calls.
 * Implements strict SSL verification, mock injection for automated tests,
 * dynamic environment loading, and full REST CRUD helpers.
 */

// Load .env file if available
if (!function_exists('load_env_file')) {
    function load_env_file($path) {
        if (!file_exists($path)) {
            return false;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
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
        return true;
    }
}
load_env_file(__DIR__ . '/.env');

// Supabase URL & Key Configuration (Strictly from environment, no hardcoded secrets)
if (!defined('SUPABASE_URL')) {
    $supabaseUrl = getenv('SUPABASE_URL');
    if ($supabaseUrl === false || trim($supabaseUrl) === '') {
        $supabaseUrl = $_ENV['SUPABASE_URL'] ?? ($_SERVER['SUPABASE_URL'] ?? '');
    }
    define('SUPABASE_URL', rtrim(trim((string)$supabaseUrl), '/'));
}

if (!defined('SUPABASE_KEY')) {
    $supabaseKey = getenv('SUPABASE_SERVICE_ROLE_KEY')
        ?: (getenv('SUPABASE_SERVICE_KEY')
        ?: (getenv('SUPABASE_KEY')
        ?: ($_ENV['SUPABASE_SERVICE_ROLE_KEY'] ?? ($_ENV['SUPABASE_SERVICE_KEY'] ?? ($_ENV['SUPABASE_KEY'] ?? '')))));
    define('SUPABASE_KEY', trim((string)$supabaseKey));
}

/**
 * Global mock HTTP handler for automated testing.
 * @var callable|null
 */
$GLOBALS['__supabase_mock_http_handler'] = null;

/**
 * Sets or clears a mock HTTP handler for automated tests to simulate Supabase responses.
 *
 * Handler signature:
 * function(string $method, string $url, array $headers, ?string $body): array
 * Expected return:
 * ['status' => int, 'response' => mixed, 'error' => ?string]
 *
 * @param callable|null $handler
 * @return void
 */
function supabase_set_http_handler(?callable $handler): void
{
    $GLOBALS['__supabase_mock_http_handler'] = $handler;
}

/**
 * Executes a REST HTTP request against Supabase PostgREST endpoint.
 *
 * @param string $method HTTP method (GET, POST, PATCH, DELETE)
 * @param string $endpoint Full URL endpoint
 * @param array $headers List of HTTP headers
 * @param string|null $body Request payload
 * @return array ['success' => bool, 'status' => int, 'response' => mixed, 'error' => ?string]
 */
function supabase_request(string $method, string $endpoint, array $headers = [], ?string $body = null): array
{
    // Test interceptor hook
    if (isset($GLOBALS['__supabase_mock_http_handler']) && is_callable($GLOBALS['__supabase_mock_http_handler'])) {
        $mockResult = call_user_func($GLOBALS['__supabase_mock_http_handler'], $method, $endpoint, $headers, $body);
        $status = (int)($mockResult['status'] ?? 200);
        $rawResponse = $mockResult['response'] ?? null;
        $response = is_string($rawResponse) ? json_decode($rawResponse, true) : $rawResponse;
        $error = $mockResult['error'] ?? null;

        if ($status >= 200 && $status < 300) {
            return [
                'success'  => true,
                'status'   => $status,
                'response' => $response,
                'error'    => null
            ];
        }

        return [
            'success'  => false,
            'status'   => $status,
            'response' => $response,
            'error'    => $error ?: ('Supabase REST API Error (HTTP ' . $status . ')')
        ];
    }

    // Verify credentials when performing real HTTP requests
    if (empty(SUPABASE_URL) || empty(SUPABASE_KEY)) {
        return [
            'success'  => false,
            'status'   => 0,
            'response' => null,
            'error'    => 'Supabase configuration error: SUPABASE_URL or SUPABASE_KEY is missing or empty.'
        ];
    }

    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

    if ($body !== null && in_array($method, ['POST', 'PATCH', 'PUT'], true)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    // SSL verification: default to secure (VERIFYPEER true, VERIFYHOST 2)
    $sslVerify = true;
    $sslVerifyHost = 2;
    if (getenv('SUPABASE_SSL_VERIFY') === 'false' || (isset($_ENV['SUPABASE_SSL_VERIFY']) && $_ENV['SUPABASE_SSL_VERIFY'] === 'false')) {
        $sslVerify = false;
        $sslVerifyHost = 0;
    }
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $sslVerify);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $sslVerifyHost);

    $caBundle = getenv('SUPABASE_CA_BUNDLE') ?: ($_ENV['SUPABASE_CA_BUNDLE'] ?? null);
    if (!empty($caBundle) && file_exists($caBundle)) {
        curl_setopt($ch, CURLOPT_CAINFO, $caBundle);
    }

    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);

    if (PHP_VERSION_ID < 80500 && is_resource($ch)) {
        curl_close($ch);
    }

    if ($curlErr) {
        return [
            'success'  => false,
            'status'   => 0,
            'response' => null,
            'error'    => 'cURL Error: ' . $curlErr
        ];
    }

    $decoded = json_decode($response, true);

    if ($httpCode >= 200 && $httpCode < 300) {
        return [
            'success'  => true,
            'status'   => $httpCode,
            'response' => $decoded,
            'error'    => null
        ];
    }

    $errMsg = 'Supabase REST API Error (HTTP ' . $httpCode . '): ' . $response;
    return [
        'success'  => false,
        'status'   => $httpCode,
        'response' => $decoded,
        'error'    => $errMsg
    ];
}

/**
 * Inserts a record into a Supabase table using the REST API (PostgREST).
 *
 * @param string $table The name of the table
 * @param array $data Associative array of column => value
 * @return array ['success' => bool, 'status' => int, 'response' => mixed, 'error' => string|null]
 */
function supabase_insert(string $table, array $data): array
{
    $endpoint = rtrim(SUPABASE_URL, '/') . '/rest/v1/' . urlencode($table);
    $jsonData = json_encode($data);
    $headers = [
        'Content-Type: application/json',
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . SUPABASE_KEY,
        'Prefer: return=representation'
    ];

    return supabase_request('POST', $endpoint, $headers, $jsonData);
}

/**
 * Queries records from a Supabase table using the REST API (PostgREST).
 *
 * @param string $table The name of the table
 * @param array $params Query parameters and filters
 * @return array ['success' => bool, 'status' => int, 'response' => mixed, 'error' => string|null]
 */
function supabase_select(string $table, array $params = []): array
{
    $reservedKeys = ['select', 'order', 'limit', 'offset', 'columns'];
    $queryParams = [];

    if (!isset($params['select'])) {
        $queryParams['select'] = '*';
    }

    foreach ($params as $key => $value) {
        $lowerKey = strtolower($key);
        if (in_array($lowerKey, $reservedKeys, true)) {
            $queryParams[$key] = (string)$value;
        } elseif (is_string($value) && preg_match('/^(eq|neq|gt|gte|lt|lte|like|ilike|is|in|cs|cd|ov|sl|sr|nxr|nxl|adj|not)\./i', $value)) {
            $queryParams[$key] = $value;
        } elseif (is_null($value)) {
            $queryParams[$key] = 'is.null';
        } else {
            $queryParams[$key] = 'eq.' . (string)$value;
        }
    }

    $queryString = http_build_query($queryParams);
    $endpoint = rtrim(SUPABASE_URL, '/') . '/rest/v1/' . urlencode($table) . ($queryString !== '' ? '?' . $queryString : '');
    $headers = [
        'Content-Type: application/json',
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . SUPABASE_KEY
    ];

    return supabase_request('GET', $endpoint, $headers, null);
}

/**
 * Updates records matching criteria in a Supabase table using the REST API (PostgREST).
 *
 * @param string $table The name of the table
 * @param array $data Associative array of column => updated value
 * @param array $matchCriteria Associative array of criteria to identify rows (e.g. ['id' => 5])
 * @return array ['success' => bool, 'status' => int, 'response' => mixed, 'error' => string|null]
 */
function supabase_update(string $table, array $data, array $matchCriteria): array
{
    if (empty($matchCriteria)) {
        return [
            'success'  => false,
            'status'   => 0,
            'response' => null,
            'error'    => 'supabase_update requires non-empty $matchCriteria to prevent bulk update of all rows.'
        ];
    }

    $criteriaParams = [];
    foreach ($matchCriteria as $key => $value) {
        if (is_string($value) && preg_match('/^(eq|neq|gt|gte|lt|lte|like|ilike|is|in|cs|cd|ov|sl|sr|nxr|nxl|adj|not)\./i', $value)) {
            $criteriaParams[$key] = $value;
        } elseif (is_null($value)) {
            $criteriaParams[$key] = 'is.null';
        } else {
            $criteriaParams[$key] = 'eq.' . (string)$value;
        }
    }

    $queryString = http_build_query($criteriaParams);
    $endpoint = rtrim(SUPABASE_URL, '/') . '/rest/v1/' . urlencode($table) . '?' . $queryString;
    $jsonData = json_encode($data);
    $headers = [
        'Content-Type: application/json',
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . SUPABASE_KEY,
        'Prefer: return=representation'
    ];

    return supabase_request('PATCH', $endpoint, $headers, $jsonData);
}
