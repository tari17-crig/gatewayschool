<?php

require_once __DIR__ . '/bootstrap.php';

class NewsletterEndpointTest extends GatewayTestCase
{
    public function testSuccessfulNewsletterSubscriptionAjax(): void
    {
        $this->client->mockSupabase(201, [['id' => 1]]);
        $this->client->mockMailer(true);

        $payload = [
            'email' => 'newsletter_fan@example.com'
        ];

        $response = $this->client->post(
            'newsletter.php',
            $payload,
            ['X-Requested-With' => 'XMLHttpRequest'],
            true
        );

        $this->assertEquals(200, $response->getStatusCode());
        $json = $response->getJson();
        $this->assertNotNull($json);
        $this->assertTrue($json['success'] ?? false);
        $this->assertStringContainsString('subscribing', strtolower($json['message'] ?? ''));

        // Verify local storage backup
        $dataFile = GATEWAY_ROOT . '/data/newsletter_subscribers.json';
        $this->assertTrue(file_exists($dataFile));
        $saved = json_decode(file_get_contents($dataFile), true);
        $this->assertNotNull($saved);
        $found = false;
        foreach ($saved as $entry) {
            if (($entry['email'] ?? '') === 'newsletter_fan@example.com') {
                $found = true;
                break;
            }
        }
        $this->assertTrue($found, 'Subscriber was not recorded in newsletter_subscribers.json.');
    }

    public function testSuccessfulNewsletterSubscriptionFormPost(): void
    {
        $this->client->mockSupabase(201, [['id' => 2]]);
        $this->client->mockMailer(true);

        $payload = [
            'email' => 'browser_subscriber@example.com'
        ];

        $response = $this->client->post('newsletter.php', $payload, ['HTTP_REFERER' => 'index.html'], false);

        $this->assertTrue($response->isRedirect());
        $this->assertStringContainsString('newsletter=success', (string)$response->getRedirectUrl());
    }

    public function testValidationInvalidEmail(): void
    {
        $payload = [
            'email' => 'invalid-email-string'
        ];

        $response = $this->client->post(
            'newsletter.php',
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

    public function testDuplicateSubscriptionHandled(): void
    {
        // First mock returns 409 conflict
        $this->client->mockSupabase(409, ['message' => 'duplicate key']);
        $this->client->mockMailer(true);

        $payload = [
            'email' => 'repeat_subscriber@example.com'
        ];

        $response = $this->client->post(
            'newsletter.php',
            $payload,
            ['X-Requested-With' => 'XMLHttpRequest'],
            true
        );

        $this->assertEquals(200, $response->getStatusCode());
        $json = $response->getJson();
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertStringContainsString('already subscribed', strtolower($json['message'] ?? ''));
    }

    public function testMethodNotAllowedForGet(): void
    {
        $response = $this->client->get('newsletter.php', [], ['X-Requested-With' => 'XMLHttpRequest']);
        $this->assertEquals(405, $response->getStatusCode());
    }
}
