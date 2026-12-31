<?php

require_once __DIR__ . '/bootstrap.php';

class SecurityConfigTest extends GatewayTestCase
{
    public function testHtaccessProtectsSensitiveLocations(): void
    {
        $htaccessPath = GATEWAY_ROOT . '/.htaccess';
        $this->assertTrue(file_exists($htaccessPath), '.htaccess file must exist at project root');

        $content = file_get_contents($htaccessPath);

        // Data directory protection
        $this->assertTrue(
            strpos($content, 'RewriteRule ^data/ - [F,L]') !== false ||
            strpos($content, 'RedirectMatch 403 ^/data/') !== false,
            '.htaccess must forbid direct HTTP access to data/ directory'
        );

        // Dotfiles protection
        $this->assertStringContainsString('^\.', $content, '.htaccess must block dotfiles such as .env');

        // Sensitive extension protection
        $this->assertStringContainsString('sql', $content, '.htaccess must block .sql files');
    }

    public function testEnvExampleContainsNoSensitiveCredentials(): void
    {
        $envExamplePath = GATEWAY_ROOT . '/.env.example';
        $this->assertTrue(file_exists($envExamplePath), '.env.example file must exist at project root');

        $content = file_get_contents($envExamplePath);

        // Must not contain real publishable keys or credentials
        $this->assertStringNotContainsString('sb_publishable_', $content, '.env.example must not contain live Supabase keys');
        $this->assertStringNotContainsString('taritech17@gmail.com', $content, '.env.example must not contain real email addresses');

        // Must contain standard template placeholders
        $this->assertStringContainsString('your-project.supabase.co', $content);
        $this->assertStringContainsString('your-anon-or-service-role-key', $content);
        $this->assertStringContainsString('SMTP_HOST=', $content);
        $this->assertStringContainsString('SMTP_USER=', $content);
        $this->assertStringContainsString('SMTP_PASS=', $content);
    }

    public function testMigrationGuideHasPasswordRedacted(): void
    {
        $guidePath = GATEWAY_ROOT . '/Supabase_Migration_Guide.md';
        $this->assertTrue(file_exists($guidePath), 'Supabase_Migration_Guide.md must exist');

        $content = file_get_contents($guidePath);

        // Raw database password must be removed
        $this->assertStringNotContainsString(
            'GatewayEdu2026!SecureDb#',
            $content,
            'Live database password must be redacted from documentation'
        );

        // Must have redaction placeholder
        $this->assertStringContainsString(
            '[REDACTED_DATABASE_PASSWORD]',
            $content,
            'Documentation must contain [REDACTED_DATABASE_PASSWORD]'
        );
    }

    public function testCsvExportPreventsFormulaInjection(): void
    {
        $manager = new InquiryManager();

        $dangerousRecords = [
            [
                'name'    => '=CMD|"/C calc"!A0',
                'email'   => '+1234567890',
                'subject' => '-2+5',
                'message' => '@SUM(1+1)'
            ]
        ];

        $headers = [
            'name'    => 'Name',
            'email'   => 'Email',
            'subject' => 'Subject',
            'message' => 'Message'
        ];

        $csv = $manager->exportToCsv($dangerousRecords, $headers);

        $this->assertStringContainsString("'=CMD", $csv);
        $this->assertStringContainsString("'+1234567890", $csv);
        $this->assertStringContainsString("'-2+5", $csv);
        $this->assertStringContainsString("'@SUM", $csv);
    }

    public function testInquiryManagerStripsIdAndStatusFromSupabasePayload(): void
    {
        $capturedAdmissions = [];
        $capturedContacts = [];

        supabase_set_http_handler(function ($method, $endpoint, $headers, $body) use (&$capturedAdmissions, &$capturedContacts) {
            $decoded = json_decode($body, true);
            if (strpos($endpoint, 'admissions') !== false) {
                $capturedAdmissions[] = $decoded;
            } elseif (strpos($endpoint, 'contacts') !== false) {
                $capturedContacts[] = $decoded;
            }
            return ['status' => 201, 'response' => [['id' => 999]], 'error' => null];
        });

        $manager = new InquiryManager();

        $manager->recordAdmission([
            'id'              => 'temp_id_123',
            'status'          => 'pending',
            'firstname'       => 'Jane',
            'surname'         => 'Doe',
            'email'           => 'jane@example.com',
            'phone'           => '+256700000000',
            'classapplied'    => 'Year 1'
        ]);

        $manager->recordContact([
            'id'              => 'temp_contact_456',
            'status'          => 'unread',
            'name'            => 'Jane Doe',
            'email'           => 'jane@example.com',
            'message'         => 'Hello'
        ]);

        supabase_set_http_handler(null);

        $this->assertCount(1, $capturedAdmissions);
        $this->assertArrayNotHasKey('id', $capturedAdmissions[0]);
        $this->assertArrayNotHasKey('status', $capturedAdmissions[0]);

        $this->assertCount(1, $capturedContacts);
        $this->assertArrayNotHasKey('id', $capturedContacts[0]);
        $this->assertArrayNotHasKey('status', $capturedContacts[0]);
    }

    public function testDockerfileHardenedConfiguration(): void
    {
        $dockerfilePath = GATEWAY_ROOT . '/Dockerfile';
        $this->assertTrue(file_exists($dockerfilePath), 'Dockerfile must exist at project root');

        $content = file_get_contents($dockerfilePath);

        $this->assertStringContainsString('php:8.2-apache', $content, 'Dockerfile must use PHP 8.2 Apache base image');
        $this->assertStringContainsString('a2enmod rewrite', $content, 'Dockerfile must enable Apache mod_rewrite');
        $this->assertStringContainsString('AllowOverride All', $content, 'Dockerfile must configure AllowOverride All for .htaccess');
        $this->assertStringContainsString('${PORT:-80}', $content, 'Dockerfile must dynamically bind to ${PORT:-80}');
        $this->assertStringContainsString('/health.php', $content, 'Dockerfile must monitor /health.php');
    }

    public function testRenderYamlZeroSecretsAndHealthCheck(): void
    {
        $renderPath = GATEWAY_ROOT . '/render.yaml';
        $this->assertTrue(file_exists($renderPath), 'render.yaml must exist at project root');

        $content = file_get_contents($renderPath);

        $this->assertStringContainsString('healthCheckPath: /health.php', $content, 'render.yaml must define /health.php health check path');
        $this->assertStringContainsString('env: docker', $content, 'render.yaml must define docker environment');
        $this->assertStringContainsString('sync: false', $content, 'render.yaml must protect sensitive secrets with sync: false');
        $this->assertStringNotContainsString('qejd nnlw hkis aywa', $content, 'render.yaml must never contain live passwords');
    }

    public function testDockerignoreExcludesSensitiveFiles(): void
    {
        $dockerignorePath = GATEWAY_ROOT . '/.dockerignore';
        $this->assertTrue(file_exists($dockerignorePath), '.dockerignore must exist at project root');

        $content = file_get_contents($dockerignorePath);

        $this->assertStringContainsString('.env', $content, '.dockerignore must exclude .env');
        $this->assertStringContainsString('.git', $content, '.dockerignore must exclude .git');
        $this->assertStringContainsString('.agents', $content, '.dockerignore must exclude .agents');
    }

    public function testHealthEndpointReturnsHealthyStatus(): void
    {
        $healthPath = GATEWAY_ROOT . '/health.php';
        $this->assertTrue(file_exists($healthPath), 'health.php must exist at project root');

        ob_start();
        include $healthPath;
        $output = ob_get_clean();

        $decoded = json_decode($output, true);
        $this->assertNotNull($decoded, 'health.php output must be valid JSON');
        $this->assertEquals('healthy', $decoded['status'] ?? null, 'health.php status must be healthy');
        $this->assertEquals('gateway-education-services', $decoded['service'] ?? null, 'health.php service name must match');
        $this->assertTrue(($decoded['checks']['php_engine'] ?? null) === 'ok', 'php_engine check must be ok');
    }
}
