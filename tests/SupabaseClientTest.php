<?php

require_once __DIR__ . '/bootstrap.php';

class SupabaseClientTest extends GatewayTestCase
{
    public function tearDown(): void
    {
        parent::tearDown();
        supabase_set_http_handler(null);
    }

    public function testSupabaseInsertSuccess(): void
    {
        $captured = [];
        supabase_set_http_handler(function ($method, $endpoint, $headers, $body) use (&$captured) {
            $captured = [
                'method'   => $method,
                'endpoint' => $endpoint,
                'headers'  => $headers,
                'body'     => json_decode($body, true)
            ];
            return [
                'status'   => 201,
                'response' => [['id' => 101, 'surname' => 'Smith']],
                'error'    => null
            ];
        });

        $result = supabase_insert('admissions', ['surname' => 'Smith', 'firstname' => 'John']);

        $this->assertTrue($result['success']);
        $this->assertEquals(201, $result['status']);
        $this->assertNull($result['error']);
        $this->assertEquals('POST', $captured['method']);
        $this->assertStringContainsString('/rest/v1/admissions', $captured['endpoint']);
        $this->assertEquals('Smith', $captured['body']['surname']);
        $this->assertEquals('John', $captured['body']['firstname']);
    }

    public function testSupabaseInsertErrorHandling(): void
    {
        supabase_set_http_handler(function ($method, $endpoint, $headers, $body) {
            return [
                'status'   => 400,
                'response' => ['message' => 'duplicate key value violates unique constraint'],
                'error'    => 'duplicate key value violates unique constraint'
            ];
        });

        $result = supabase_insert('contacts', ['email' => 'duplicate@example.com']);

        $this->assertFalse($result['success']);
        $this->assertEquals(400, $result['status']);
        $this->assertStringContainsString('duplicate key value', $result['error']);
    }

    public function testSupabaseSelectQueryBuilding(): void
    {
        $capturedEndpoint = '';
        supabase_set_http_handler(function ($method, $endpoint, $headers, $body) use (&$capturedEndpoint) {
            $capturedEndpoint = $endpoint;
            return [
                'status'   => 200,
                'response' => [['id' => 1, 'email' => 'test@example.com']],
                'error'    => null
            ];
        });

        $result = supabase_select('contacts', ['status' => 'unread', 'limit' => 10]);

        $this->assertTrue($result['success']);
        $this->assertEquals(200, $result['status']);
        $this->assertStringContainsString('/rest/v1/contacts', $capturedEndpoint);
        $this->assertStringContainsString('status=eq.unread', $capturedEndpoint);
        $this->assertStringContainsString('limit=10', $capturedEndpoint);
    }

    public function testSupabaseUpdateWithoutCriteriaFailsSafely(): void
    {
        $result = supabase_update('contacts', ['status' => 'read'], []);

        $this->assertFalse($result['success']);
        $this->assertEquals(0, $result['status']);
        $this->assertStringContainsString('requires non-empty $matchCriteria', $result['error']);
    }

    public function testSupabaseUpdateWithCriteria(): void
    {
        $captured = [];
        supabase_set_http_handler(function ($method, $endpoint, $headers, $body) use (&$captured) {
            $captured = [
                'method'   => $method,
                'endpoint' => $endpoint,
                'body'     => json_decode($body, true)
            ];
            return [
                'status'   => 200,
                'response' => [['id' => 55, 'status' => 'replied']],
                'error'    => null
            ];
        });

        $result = supabase_update('contacts', ['status' => 'replied'], ['id' => 55]);

        $this->assertTrue($result['success']);
        $this->assertEquals('PATCH', $captured['method']);
        $this->assertStringContainsString('id=eq.55', $captured['endpoint']);
        $this->assertEquals('replied', $captured['body']['status']);
    }
}
