<?php

require_once __DIR__ . '/bootstrap.php';

class AdmissionsEndpointTest extends GatewayTestCase
{
    public function testSuccessfulAjaxSubmission(): void
    {
        $this->client->mockSupabase(201, [['id' => 1]]);
        $this->client->mockMailer(true);
        $this->client->mockMailer(true);

        $payload = [
            'surname'      => 'Mukasa',
            'firstname'    => 'Brian',
            'phone'        => '+256701234567',
            'email'        => 'bmukasa@example.com',
            'classapplied' => 'Year 7',
            'age'          => 12,
            'nationality'  => 'Ugandan',
            'parentname'   => 'Mr. Mukasa'
        ];

        $response = $this->client->post(
            'addmission.php',
            $payload,
            ['X-Requested-With' => 'XMLHttpRequest'],
            true
        );

        $this->assertEquals(200, $response->getStatusCode());
        $json = $response->getJson();
        $this->assertNotNull($json);
        $this->assertTrue($json['success'] ?? false);
        $this->assertEquals('admission-thank-you.html', $json['redirect'] ?? '');

        // Verify local storage backup was populated
        $dataFile = GATEWAY_ROOT . '/data/admissions.json';
        $this->assertTrue(file_exists($dataFile));
        $saved = json_decode(file_get_contents($dataFile), true);
        $this->assertNotNull($saved);
        $found = false;
        foreach ($saved as $entry) {
            if (($entry['email'] ?? '') === 'bmukasa@example.com') {
                $found = true;
                $this->assertEquals('Mukasa', $entry['surname']);
                $this->assertEquals('Brian', $entry['firstname']);
                break;
            }
        }
        $this->assertTrue($found, 'Submitted application was not found in admissions.json backup.');

        // Verify Supabase payload had status and id stripped
        $supaReq = $this->client->getLastSupabaseRequest();
        $this->assertNotNull($supaReq);
        $this->assertArrayNotHasKey('id', $supaReq['decoded']);
        $this->assertArrayNotHasKey('status', $supaReq['decoded']);
    }

    public function testSuccessfulStandardFormSubmissionRedirects(): void
    {
        $this->client->mockSupabase(201, [['id' => 2]]);
        $this->client->mockMailer(true);
        $this->client->mockMailer(true);

        $payload = [
            'surname'      => 'Alinda',
            'firstname'    => 'Joan',
            'phone'        => '+256782345678',
            'email'        => 'alinda@example.com',
            'classapplied' => 'Senior 2'
        ];

        $response = $this->client->post('addmission.php', $payload, [], false);

        $this->assertTrue($response->isRedirect());
        $this->assertStringContainsString('admission-thank-you.html', (string)$response->getRedirectUrl());
    }

    public function testValidationMissingRequiredFields(): void
    {
        $payload = [
            'firstname'    => 'NoSurname',
            'phone'        => '+256700000000',
            'email'        => 'nosurname@example.com',
            'classapplied' => 'Year 1'
        ];

        $response = $this->client->post(
            'addmission.php',
            $payload,
            ['X-Requested-With' => 'XMLHttpRequest'],
            true
        );

        $this->assertEquals(400, $response->getStatusCode());
        $json = $response->getJson();
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertStringContainsString('surname is required', strtolower($json['message'] ?? ''));
    }

    public function testValidationInvalidEmail(): void
    {
        $payload = [
            'surname'      => 'Okello',
            'firstname'    => 'Patrick',
            'phone'        => '+256711111111',
            'email'        => 'not-an-email',
            'classapplied' => 'Primary 1'
        ];

        $response = $this->client->post(
            'addmission.php',
            $payload,
            ['X-Requested-With' => 'XMLHttpRequest'],
            true
        );

        $this->assertEquals(400, $response->getStatusCode());
        $json = $response->getJson();
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertStringContainsString('valid email', strtolower($json['message'] ?? ''));
    }

    public function testValidationInvalidAge(): void
    {
        $payload = [
            'surname'      => 'Batte',
            'firstname'    => 'Joshua',
            'phone'        => '+256701112233',
            'email'        => 'jbatte@example.com',
            'classapplied' => 'Kindergarten',
            'age'          => 45
        ];

        $response = $this->client->post(
            'addmission.php',
            $payload,
            ['X-Requested-With' => 'XMLHttpRequest'],
            true
        );

        $this->assertEquals(400, $response->getStatusCode());
        $json = $response->getJson();
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertStringContainsString('between 1 and 25', $json['message'] ?? '');
    }

    public function testMethodNotAllowedForGet(): void
    {
        $response = $this->client->get('addmission.php', [], ['X-Requested-With' => 'XMLHttpRequest']);
        $this->assertEquals(405, $response->getStatusCode());
    }
}
