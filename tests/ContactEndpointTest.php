<?php

require_once __DIR__ . '/bootstrap.php';

class ContactEndpointTest extends GatewayTestCase
{
    public function testSuccessfulAjaxContactSubmission(): void
    {
        $this->client->mockSupabase(201, [['id' => 10]]);
        $this->client->mockMailer(true);
        $this->client->mockMailer(true);

        $payload = [
            'name'    => 'John Okot',
            'email'   => 'jokot@example.com',
            'phone'   => '+256772123456',
            'subject' => 'School Transport Inquiry',
            'message' => 'Do you provide school shuttle services around Entebbe?'
        ];

        $response = $this->client->post(
            'contact.php',
            $payload,
            ['X-Requested-With' => 'XMLHttpRequest'],
            true
        );

        $this->assertEquals(200, $response->getStatusCode());
        $json = $response->getJson();
        $this->assertNotNull($json);
        $this->assertTrue($json['success'] ?? false);
        $this->assertEquals('Message sent successfully.', $json['message'] ?? '');

        // Verify local storage backup
        $dataFile = GATEWAY_ROOT . '/data/contacts.json';
        $this->assertTrue(file_exists($dataFile));
        $saved = json_decode(file_get_contents($dataFile), true);
        $this->assertNotNull($saved);
        $found = false;
        foreach ($saved as $entry) {
            if (($entry['email'] ?? '') === 'jokot@example.com') {
                $found = true;
                $this->assertEquals('John Okot', $entry['name']);
                break;
            }
        }
        $this->assertTrue($found, 'Submitted contact inquiry was not saved to contacts.json.');

        // Verify Supabase insert payload had status and id stripped
        $supaReq = $this->client->getLastSupabaseRequest();
        $this->assertNotNull($supaReq);
        $this->assertArrayNotHasKey('id', $supaReq['decoded']);
        $this->assertArrayNotHasKey('status', $supaReq['decoded']);
    }

    public function testSuccessfulStandardFormSubmissionRedirect(): void
    {
        $this->client->mockSupabase(201, [['id' => 11]]);
        $this->client->mockMailer(true);

        $payload = [
            'name'    => 'Mary Nabirye',
            'email'   => 'mary@example.com',
            'phone'   => '+256750000000',
            'subject' => 'Curriculum Questions',
            'message' => 'Please provide information about UNEB curriculum.'
        ];

        $response = $this->client->post('contact.php', $payload, [], false);

        $this->assertTrue($response->isRedirect());
        $this->assertStringContainsString('contact-thank-you.html', (string)$response->getRedirectUrl());
    }

    public function testValidationMissingName(): void
    {
        $payload = [
            'email'   => 'noname@example.com',
            'message' => 'Hello there'
        ];

        $response = $this->client->post(
            'contact.php',
            $payload,
            ['X-Requested-With' => 'XMLHttpRequest'],
            true
        );

        $this->assertEquals(400, $response->getStatusCode());
        $json = $response->getJson();
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertStringContainsString('name is required', strtolower($json['message'] ?? ''));
    }

    public function testValidationInvalidEmail(): void
    {
        $payload = [
            'name'    => 'Invalid Emailer',
            'email'   => 'bad-email-format',
            'message' => 'Valid message text'
        ];

        $response = $this->client->post(
            'contact.php',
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

    public function testValidationMissingMessage(): void
    {
        $payload = [
            'name'  => 'Missing Message',
            'email' => 'valid@example.com'
        ];

        $response = $this->client->post(
            'contact.php',
            $payload,
            ['X-Requested-With' => 'XMLHttpRequest'],
            true
        );

        $this->assertEquals(400, $response->getStatusCode());
        $json = $response->getJson();
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertStringContainsString('message is required', strtolower($json['message'] ?? ''));
    }

    public function testDirectGetRequestRedirects(): void
    {
        $response = $this->client->get('contact.php');
        $this->assertTrue($response->isRedirect());
        $this->assertStringContainsString('contactus.html', (string)$response->getRedirectUrl());
    }
}
