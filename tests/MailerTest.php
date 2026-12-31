<?php

require_once __DIR__ . '/bootstrap.php';

class MailerTest extends GatewayTestCase
{
    public function tearDown(): void
    {
        parent::tearDown();
        mailer_set_mock_handler(null);
    }

    public function testGetMailConfigReturnsExpectedKeys(): void
    {
        $config = get_mail_config();

        $this->assertArrayHasKey('smtp_host', $config);
        $this->assertArrayHasKey('smtp_port', $config);
        $this->assertArrayHasKey('from_email', $config);
        $this->assertArrayHasKey('from_name', $config);
        $this->assertArrayHasKey('site_url', $config);
    }

    public function testSendEmailDispatchesThroughMockHandler(): void
    {
        $captured = [];
        mailer_set_mock_handler(function ($to, $subject, $htmlContent, $plainText) use (&$captured) {
            $captured = [
                'to'          => $to,
                'subject'     => $subject,
                'htmlContent' => $htmlContent,
                'plainText'   => $plainText
            ];
            return ['success' => true, 'method' => 'mock_smtp'];
        });

        $result = send_email('student@example.com', 'Welcome to Gateway', '<p>Welcome</p>');

        $this->assertTrue($result['success']);
        $this->assertEquals('mock_smtp', $result['method']);
        $this->assertEquals('student@example.com', $captured['to']);
        $this->assertEquals('Welcome to Gateway', $captured['subject']);
        $this->assertStringContainsString('Welcome', $captured['htmlContent']);
        $this->assertStringContainsString('Welcome', $captured['plainText']);
    }

    public function testSendNewsletterConfirmation(): void
    {
        $dispatchedTo = '';
        mailer_set_mock_handler(function ($to, $subject, $html, $plain) use (&$dispatchedTo) {
            $dispatchedTo = $to;
            return ['success' => true, 'method' => 'mock'];
        });

        $result = send_newsletter_confirmation('subscriber@example.com');

        $this->assertTrue($result['success']);
        $this->assertEquals('subscriber@example.com', $dispatchedTo);
    }

    public function testSendAdmissionConfirmation(): void
    {
        $captured = [];
        mailer_set_mock_handler(function ($to, $subject, $html, $plain) use (&$captured) {
            $captured[] = ['to' => $to, 'subject' => $subject, 'html' => $html];
            return ['success' => true, 'method' => 'mock'];
        });

        $admissionData = [
            'firstname'    => 'David',
            'surname'      => 'Kato',
            'parentname'   => 'Dr. Kato',
            'email'        => 'parent@example.com',
            'classapplied' => 'Primary 4'
        ];

        $result = send_admission_confirmation($admissionData);

        $this->assertTrue($result['success']);
        $this->assertCount(1, $captured);
        $this->assertEquals('parent@example.com', $captured[0]['to']);
        $this->assertStringContainsString('Admission Application Received', $captured[0]['subject']);
        $this->assertStringContainsString('David Kato', $captured[0]['html']);
        $this->assertStringContainsString('Primary 4', $captured[0]['html']);
    }

    public function testSendAdmissionAdminAlert(): void
    {
        $captured = [];
        mailer_set_mock_handler(function ($to, $subject, $html, $plain) use (&$captured) {
            $captured[] = ['to' => $to, 'subject' => $subject, 'html' => $html];
            return ['success' => true, 'method' => 'mock'];
        });

        $admissionData = [
            'firstname'    => 'Sarah',
            'surname'      => 'Namukasa',
            'classapplied' => 'Senior 1'
        ];

        $result = send_admission_admin_alert($admissionData);

        $this->assertTrue($result['success']);
        $this->assertCount(1, $captured);
        $this->assertStringContainsString('New Admission Application', $captured[0]['subject']);
        $this->assertStringContainsString('Sarah Namukasa', $captured[0]['subject']);
    }

    public function testSendContactNotificationSendsBothUserAckAndAdminAlert(): void
    {
        $emails = [];
        mailer_set_mock_handler(function ($to, $subject, $html, $plain) use (&$emails) {
            $emails[] = ['to' => $to, 'subject' => $subject];
            return ['success' => true, 'method' => 'mock'];
        });

        $contactData = [
            'name'    => 'Grace Acan',
            'email'   => 'grace@example.com',
            'subject' => 'School Fees Structure',
            'message' => 'Please provide the tuition structure.'
        ];

        $result = send_contact_notification($contactData);

        $this->assertTrue($result['success']);
        // Sends both user acknowledgement and admin alert
        $this->assertCount(2, $emails);
        $this->assertEquals('grace@example.com', $emails[0]['to']);
        $this->assertStringContainsString('We Received Your Inquiry', $emails[0]['subject']);
        $this->assertStringContainsString('New Website Contact Inquiry', $emails[1]['subject']);
    }
}
