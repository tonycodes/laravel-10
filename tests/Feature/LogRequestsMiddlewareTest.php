<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LogRequestsMiddlewareTest extends TestCase
{
    /**
     * The log file path.
     *
     * @var string
     */
    protected $logPath;

    /**
     * Set up the test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->logPath = storage_path('logs/requests.log');

        // Clean up the log file before each test
        if (File::exists($this->logPath)) {
            File::delete($this->logPath);
        }
    }

    /**
     * Test that requests are logged to the requests.log file.
     */
    public function test_request_is_logged_to_file(): void
    {
        // Make a GET request to the home page
        $response = $this->get('/');

        // Verify the response is successful
        $response->assertStatus(200);

        // Verify the log file was created
        $this->assertTrue(File::exists($this->logPath));

        // Read the log file
        $logContent = File::get($this->logPath);

        // Verify the log contains the expected format: [timestamp] METHOD /URI STATUS_CODE
        $this->assertStringContainsString('GET', $logContent);
        $this->assertStringContainsString('/', $logContent);
        $this->assertStringContainsString('200', $logContent);
    }

    /**
     * Test that multiple requests are logged.
     */
    public function test_multiple_requests_are_logged(): void
    {
        // Make multiple requests
        $this->get('/');
        $this->post('/api/test', []);
        $this->get('/nonexistent');

        // Verify the log file exists
        $this->assertTrue(File::exists($this->logPath));

        // Read the log file
        $logContent = File::get($this->logPath);
        $lines = explode(PHP_EOL, trim($logContent));

        // Verify we have 3 log entries (excluding the empty line at the end)
        $this->assertCount(3, $lines);

        // Verify the first request
        $this->assertStringContainsString('GET', $lines[0]);
        $this->assertStringContainsString('/', $lines[0]);
        $this->assertStringContainsString('200', $lines[0]);

        // Verify the second request (POST to /api/test)
        $this->assertStringContainsString('POST', $lines[1]);
        $this->assertStringContainsString('/api/test', $lines[1]);

        // Verify the third request (GET to nonexistent)
        $this->assertStringContainsString('GET', $lines[2]);
        $this->assertStringContainsString('/nonexistent', $lines[2]);
        $this->assertStringContainsString('404', $lines[2]);
    }

    /**
     * Test that log entries have the correct timestamp format.
     */
    public function test_log_entries_have_correct_timestamp_format(): void
    {
        // Make a request
        $this->get('/');

        // Read the log file
        $logContent = File::get($this->logPath);

        // Verify the timestamp is in ISO8601 format [YYYY-MM-DDTHH:MM:SSZ]
        $this->assertMatchesRegularExpression(
            '/\[\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\]/',
            $logContent
        );
    }

    /**
     * Clean up after tests.
     */
    protected function tearDown(): void
    {
        // Clean up the log file
        if (File::exists($this->logPath)) {
            File::delete($this->logPath);
        }
        parent::tearDown();
    }
}
