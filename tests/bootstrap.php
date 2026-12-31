<?php

/**
 * Ernest Gateway Education Services - Test Suite Bootstrap & Harness
 * Provides test sandbox, test case assertions, and isolated endpoint test client.
 */

define('GATEWAY_ROOT', dirname(__DIR__));

require_once GATEWAY_ROOT . '/supabase_rest_config.php';
require_once GATEWAY_ROOT . '/mailer.php';
require_once GATEWAY_ROOT . '/admin/models/InquiryManager.php';

class TestAssertionException extends Exception
{
}

abstract class GatewayTestCase
{
    protected int $assertionCount = 0;
    protected ?TestClient $client = null;
    protected array $dataBackups = [];

    public function setUp(): void
    {
        $this->client = new TestClient();
        $this->dataBackups = TestSandbox::backupData();
    }

    public function tearDown(): void
    {
        TestSandbox::restoreData($this->dataBackups);
        if ($this->client !== null) {
            $this->client->cleanUp();
        }
    }

    public function getAssertionCount(): int
    {
        return $this->assertionCount;
    }

    protected function assertTrue(bool $condition, string $message = 'Failed asserting that condition is true.'): void
    {
        $this->assertionCount++;
        if (!$condition) {
            throw new TestAssertionException($message);
        }
    }

    protected function assertFalse(bool $condition, string $message = 'Failed asserting that condition is false.'): void
    {
        $this->assertionCount++;
        if ($condition) {
            throw new TestAssertionException($message);
        }
    }

    protected function assertEquals($expected, $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if ($expected !== $actual) {
            $msg = $message ?: ("Failed asserting that " . var_export($actual, true) . " equals expected " . var_export($expected, true) . ".");
            throw new TestAssertionException($msg);
        }
    }

    protected function assertNotEquals($expected, $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if ($expected === $actual) {
            $msg = $message ?: ("Failed asserting that values are not identical.");
            throw new TestAssertionException($msg);
        }
    }

    protected function assertNull($actual, string $message = 'Failed asserting that value is null.'): void
    {
        $this->assertionCount++;
        if ($actual !== null) {
            throw new TestAssertionException($message . " Got: " . var_export($actual, true));
        }
    }

    protected function assertNotNull($actual, string $message = 'Failed asserting that value is not null.'): void
    {
        $this->assertionCount++;
        if ($actual === null) {
            throw new TestAssertionException($message);
        }
    }

    protected function assertStringContainsString(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertionCount++;
        if (strpos($haystack, $needle) === false) {
            $msg = $message ?: ("Failed asserting that haystack contains '$needle'.");
            throw new TestAssertionException($msg);
        }
    }

    protected function assertStringNotContainsString(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertionCount++;
        if (strpos($haystack, $needle) !== false) {
            $msg = $message ?: ("Failed asserting that haystack does not contain '$needle'.");
            throw new TestAssertionException($msg);
        }
    }

    protected function assertArrayHasKey(string|int $key, array $array, string $message = ''): void
    {
        $this->assertionCount++;
        if (!array_key_exists($key, $array)) {
            $msg = $message ?: ("Failed asserting that array contains key '$key'.");
            throw new TestAssertionException($msg);
        }
    }

    protected function assertArrayNotHasKey(string|int $key, array $array, string $message = ''): void
    {
        $this->assertionCount++;
        if (array_key_exists($key, $array)) {
            $msg = $message ?: ("Failed asserting that array does not contain key '$key'.");
            throw new TestAssertionException($msg);
        }
    }

    protected function assertMatchesRegularExpression(string $pattern, string $string, string $message = ''): void
    {
        $this->assertionCount++;
        if (!preg_match($pattern, $string)) {
            $msg = $message ?: ("Failed asserting that '$string' matches pattern '$pattern'.");
            throw new TestAssertionException($msg);
        }
    }

    protected function assertCount(int $expectedCount, countable|array $countable, string $message = ''): void
    {
        $this->assertionCount++;
        $actualCount = count($countable);
        if ($actualCount !== $expectedCount) {
            $msg = $message ?: ("Failed asserting count $actualCount matches expected $expectedCount.");
            throw new TestAssertionException($msg);
        }
    }

    protected function fail(string $message = 'Test failed.'): void
    {
        throw new TestAssertionException($message);
    }
}

class TestSandbox
{
    public static function backupData(): array
    {
        $dataDir = GATEWAY_ROOT . '/data';
        $backups = [];
        if (is_dir($dataDir)) {
            $files = glob($dataDir . '/*.json');
            if ($files) {
                foreach ($files as $file) {
                    $backups[$file] = @file_get_contents($file);
                }
            }
        }
        return $backups;
    }

    public static function restoreData(array $backups): void
    {
        $dataDir = GATEWAY_ROOT . '/data';
        if (is_dir($dataDir)) {
            $currentFiles = glob($dataDir . '/*.json');
            if ($currentFiles) {
                foreach ($currentFiles as $file) {
                    if (!isset($backups[$file])) {
                        @unlink($file);
                    }
                }
            }
        }
        foreach ($backups as $file => $content) {
            if ($content !== false) {
                @file_put_contents($file, $content);
            }
        }
    }
}

class TestResponse
{
    private int $statusCode;
    private array $headers;
    private string $body;
    private ?array $json = null;

    public function __construct(int $statusCode, array $headers, string $body)
    {
        $this->statusCode = $statusCode;
        $this->headers = $headers;
        $this->body = $body;

        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            $this->json = $decoded;
        }
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getHeader(string $name): ?string
    {
        $lowerName = strtolower($name);
        foreach ($this->headers as $header) {
            if (is_string($header) && strpos($header, ':') !== false) {
                list($key, $val) = explode(':', $header, 2);
                if (strtolower(trim($key)) === $lowerName) {
                    return trim($val);
                }
            }
        }
        return null;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getJson(): ?array
    {
        return $this->json;
    }

    public function isSuccess(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    public function isRedirect(): bool
    {
        return in_array($this->statusCode, [301, 302, 303, 307, 308], true) || $this->getHeader('Location') !== null;
    }

    public function getRedirectUrl(): ?string
    {
        return $this->getHeader('Location');
    }
}

class TestClient
{
    private array $supabaseMockResponses = [];
    private array $mailerMockResponses = [];
    private array $tempFiles = [];
    private array $capturedSupabaseRequests = [];
    private array $capturedEmails = [];

    public function mockSupabase(int $status = 200, mixed $response = [], ?string $error = null): self
    {
        $this->supabaseMockResponses[] = [
            'status'   => $status,
            'response' => $response,
            'error'    => $error
        ];
        return $this;
    }

    public function mockMailer(bool $success = true, string $method = 'mock', ?string $error = null): self
    {
        $this->mailerMockResponses[] = [
            'success' => $success,
            'method'  => $method,
            'error'   => $error
        ];
        return $this;
    }

    public function getCapturedSupabaseRequests(): array
    {
        return $this->capturedSupabaseRequests;
    }

    public function getLastSupabaseRequest(): ?array
    {
        if (empty($this->capturedSupabaseRequests)) {
            return null;
        }
        return end($this->capturedSupabaseRequests);
    }

    public function getCapturedEmails(): array
    {
        return $this->capturedEmails;
    }

    public function getLastEmail(): ?array
    {
        if (empty($this->capturedEmails)) {
            return null;
        }
        return end($this->capturedEmails);
    }

    public function cleanUp(): void
    {
        foreach ($this->tempFiles as $file) {
            if (file_exists($file)) {
                @unlink($file);
            }
        }
        $this->tempFiles = [];
    }

    public function post(string $endpoint, array $data = [], array $headers = [], bool $isJson = false): TestResponse
    {
        $body = null;
        if ($isJson) {
            $body = json_encode($data);
            $headers['Content-Type'] = 'application/json';
        } else {
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';
        }
        return $this->request('POST', $endpoint, $data, $headers, $body);
    }

    public function get(string $endpoint, array $params = [], array $headers = []): TestResponse
    {
        return $this->request('GET', $endpoint, $params, $headers, null);
    }

    public function request(string $method, string $endpoint, array $params = [], array $headers = [], ?string $body = null): TestResponse
    {
        $endpointPath = GATEWAY_ROOT . '/' . ltrim($endpoint, '/\\');
        if (!file_exists($endpointPath)) {
            throw new RuntimeException("Endpoint file not found: $endpointPath");
        }

        $id = uniqid('gw_test_', true);
        $tempDir = sys_get_temp_dir();
        $mockConfigFile = $tempDir . '/' . $id . '_mock.json';
        $resultFile     = $tempDir . '/' . $id . '_result.json';
        $supaLogFile    = $tempDir . '/' . $id . '_supa.json';
        $mailLogFile    = $tempDir . '/' . $id . '_mail.json';
        $runnerFile     = $tempDir . '/' . $id . '_runner.php';

        $this->tempFiles[] = $mockConfigFile;
        $this->tempFiles[] = $resultFile;
        $this->tempFiles[] = $supaLogFile;
        $this->tempFiles[] = $mailLogFile;
        $this->tempFiles[] = $runnerFile;

        $mockConfig = [
            'gateway_root'   => GATEWAY_ROOT,
            'supabase_mocks' => $this->supabaseMockResponses,
            'mailer_mocks'   => $this->mailerMockResponses,
            'supa_log'       => $supaLogFile,
            'mail_log'       => $mailLogFile,
            'result_file'    => $resultFile,
            'endpoint'       => $endpointPath,
            'method'         => strtoupper($method),
            'headers'        => $headers,
            'params'         => $params,
            'body'           => $body
        ];

        file_put_contents($mockConfigFile, json_encode($mockConfig));

        $runnerCode = <<<'PHP'
<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');

$configFile = $argv[1] ?? '';
if (!file_exists($configFile)) {
    exit(1);
}

$config = json_decode(file_get_contents($configFile), true);
$gatewayRoot = $config['gateway_root'];

// Prepare environment and globals
$_SERVER = array_merge($_SERVER, [
    'REQUEST_METHOD'  => $config['method'],
    'REQUEST_URI'     => '/' . basename($config['endpoint']),
    'SCRIPT_FILENAME' => $config['endpoint'],
    'SCRIPT_NAME'     => '/' . basename($config['endpoint']),
    'PHP_SELF'        => '/' . basename($config['endpoint']),
    'REMOTE_ADDR'     => '127.0.0.1',
    'HTTP_HOST'       => 'localhost'
]);

foreach ($config['headers'] as $hKey => $hVal) {
    $normalizedKey = strtoupper(str_replace('-', '_', $hKey));
    if ($normalizedKey === 'CONTENT_TYPE') {
        $_SERVER['CONTENT_TYPE'] = $hVal;
    } elseif ($normalizedKey === 'CONTENT_LENGTH') {
        $_SERVER['CONTENT_LENGTH'] = $hVal;
    } else {
        if (strpos($normalizedKey, 'HTTP_') === 0) {
            $_SERVER[$normalizedKey] = $hVal;
        } else {
            $_SERVER['HTTP_' . $normalizedKey] = $hVal;
        }
    }
}

if ($config['method'] === 'POST') {
    if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
        $GLOBALS['__mock_raw_input'] = $config['body'] ?? '';
    } else {
        $_POST = $config['params'];
    }
} elseif ($config['method'] === 'GET') {
    $_GET = $config['params'];
}

// Require dependencies
require_once $gatewayRoot . '/supabase_rest_config.php';
require_once $gatewayRoot . '/mailer.php';

// Mock Supabase handler
$supaMocks = $config['supabase_mocks'];
$supaIndex = 0;
supabase_set_http_handler(function($method, $endpoint, $headers, $body) use (&$supaMocks, &$supaIndex, $config) {
    $logEntry = [
        'method'   => $method,
        'endpoint' => $endpoint,
        'headers'  => $headers,
        'body'     => $body,
        'decoded'  => json_decode($body, true)
    ];
    $existing = file_exists($config['supa_log']) ? json_decode(file_get_contents($config['supa_log']), true) : [];
    $existing[] = $logEntry;
    file_put_contents($config['supa_log'], json_encode($existing));

    if (isset($supaMocks[$supaIndex])) {
        $res = $supaMocks[$supaIndex++];
        return $res;
    }
    return ['status' => 200, 'response' => ['mock' => true], 'error' => null];
});

// Mock Mailer handler
$mailMocks = $config['mailer_mocks'];
$mailIndex = 0;
mailer_set_mock_handler(function($to, $subject, $htmlContent, $plainText) use (&$mailMocks, &$mailIndex, $config) {
    $logEntry = [
        'to'          => $to,
        'subject'     => $subject,
        'htmlContent' => $htmlContent,
        'plainText'   => $plainText
    ];
    $existing = file_exists($config['mail_log']) ? json_decode(file_get_contents($config['mail_log']), true) : [];
    $existing[] = $logEntry;
    file_put_contents($config['mail_log'], json_encode($existing));

    if (isset($mailMocks[$mailIndex])) {
        $res = $mailMocks[$mailIndex++];
        return $res;
    }
    return ['success' => true, 'method' => 'mock_mail', 'error' => null];
});

// Header interception
$GLOBALS['__test_captured_headers'] = [];

function __test_header(string $header, bool $replace = true, ?int $responseCode = null): void
{
    $GLOBALS['__test_captured_headers'][] = $header;
    if ($responseCode !== null) {
        http_response_code($responseCode);
    }
    if (stripos($header, 'Location:') === 0 && (http_response_code() === 200 || http_response_code() === false)) {
        http_response_code(302);
    }
    @header($header, $replace, $responseCode ?: 0);
}

// Instrument endpoint code to capture header() calls reliably on CLI SAPI
$rawEndpointCode = file_get_contents($config['endpoint']);
$instrumented = preg_replace('/\bheader\s*\(/i', '__test_header(', $rawEndpointCode);
$tmpRunFile = $config['gateway_root'] . '/.tmp_run_' . uniqid() . '.php';
file_put_contents($tmpRunFile, $instrumented);

// Capture output & shutdown response
ob_start();

register_shutdown_function(function() use ($config, $tmpRunFile) {
    if (file_exists($tmpRunFile)) {
        @unlink($tmpRunFile);
    }
    $output = ob_get_clean();
    $statusCode = http_response_code() ?: 200;
    $cliHeaders = headers_list();
    $allHeaders = array_values(array_unique(array_merge($cliHeaders, $GLOBALS['__test_captured_headers'] ?? [])));

    file_put_contents($config['result_file'], json_encode([
        'statusCode' => $statusCode,
        'headers'    => $allHeaders,
        'body'       => $output
    ]));
});

// Execute instrumented endpoint
require $tmpRunFile;
PHP;

        file_put_contents($runnerFile, $runnerCode);

        // Run runner subprocess
        $phpBin = PHP_BINARY ?: 'php';
        $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($runnerFile) . ' ' . escapeshellarg($mockConfigFile);

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ];

        $process = proc_open($cmd, $descriptors, $pipes, GATEWAY_ROOT);
        $stdout = '';
        $stderr = '';
        if (is_resource($process)) {
            if ($body !== null) {
                fwrite($pipes[0], $body);
            }
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            proc_close($process);
        }

        // Collect logs
        if (file_exists($supaLogFile)) {
            $supaLogData = json_decode(file_get_contents($supaLogFile), true);
            if (is_array($supaLogData)) {
                $this->capturedSupabaseRequests = array_merge($this->capturedSupabaseRequests, $supaLogData);
            }
        }
        if (file_exists($mailLogFile)) {
            $mailLogData = json_decode(file_get_contents($mailLogFile), true);
            if (is_array($mailLogData)) {
                $this->capturedEmails = array_merge($this->capturedEmails, $mailLogData);
            }
        }

        if (!file_exists($resultFile)) {
            return new TestResponse(500, [], "Runner failed to generate response.\nSTDOUT: $stdout\nSTDERR: $stderr");
        }

        $resultData = json_decode(file_get_contents($resultFile), true);
        return new TestResponse(
            (int)($resultData['statusCode'] ?? 200),
            (array)($resultData['headers'] ?? []),
            (string)($resultData['body'] ?? '')
        );
    }
}
