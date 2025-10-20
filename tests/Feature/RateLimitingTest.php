<?php

namespace Tests\Feature;

use App\Models\Passage;
use App\Models\Result;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test passage
        Passage::factory()->create([
            'id' => 1,
            'title' => 'Test Passage',
            'content' => 'This is a test passage for rate limiting tests.',
            'char_count' => 50,
        ]);

        // Clear any existing rate limits
        RateLimiter::clear('127.0.0.1');
        RateLimiter::clear('api:127.0.0.1');
        Cache::flush();
        
        // Force clear all throttle keys
        Cache::flush();
    }

    #[Test]
    public function it_allows_requests_within_rate_limit()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 65.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ];

        // First request should succeed
        $response1 = $this->postJson('/api/results', $payload);
        $response1->assertStatus(201);

        // Second request should succeed
        $response2 = $this->postJson('/api/results', $payload);
        $response2->assertStatus(201);

        // Third request should succeed
        $response3 = $this->postJson('/api/results', $payload);
        $response3->assertStatus(201);

        // All 3 results should be in database
        $this->assertEquals(3, Result::count());
    }

    #[Test]
    public function it_blocks_requests_exceeding_rate_limit()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 65.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ];

        // Make 5 requests (the limit)
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/results', $payload);
            $response->assertStatus(201);
        }

        // 6th request should be rate limited
        $response = $this->postJson('/api/results', $payload);
        $response->assertStatus(429) // Too Many Requests
                ->assertJson([
                    'message' => 'Too Many Attempts.'
                ]);

        // Only 5 results should be in database
        $this->assertEquals(5, Result::count());
    }

    #[Test]
    public function it_includes_rate_limit_headers_in_response()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 65.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ];

        $response = $this->postJson('/api/results', $payload);

        $response->assertStatus(201)
                ->assertHeader('X-RateLimit-Limit', '5')
                ->assertHeader('X-RateLimit-Remaining', '4');
    }

    #[Test]
    public function it_decrements_remaining_requests_with_each_call()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 65.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ];

        // First request
        $response1 = $this->postJson('/api/results', $payload);
        $response1->assertHeader('X-RateLimit-Remaining', '4');

        // Second request
        $response2 = $this->postJson('/api/results', $payload);
        $response2->assertHeader('X-RateLimit-Remaining', '3');

        // Third request
        $response3 = $this->postJson('/api/results', $payload);
        $response3->assertHeader('X-RateLimit-Remaining', '2');
    }

    #[Test]
    public function it_provides_retry_after_header_when_rate_limited()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 65.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ];

        // Exhaust rate limit
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/results', $payload);
        }

        // Next request should include Retry-After header
        $response = $this->postJson('/api/results', $payload);
        $response->assertStatus(429)
                ->assertHeader('X-RateLimit-Remaining', '0');

        $this->assertTrue($response->headers->has('Retry-After'));
        $retryAfter = $response->headers->get('Retry-After');
        $this->assertIsNumeric($retryAfter);
        $this->assertGreaterThan(0, (int) $retryAfter);
    }

    #[Test]
    public function it_resets_rate_limit_after_time_window()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 65.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ];

        // Exhaust rate limit
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/results', $payload);
        }

        // Verify rate limited
        $response = $this->postJson('/api/results', $payload);
        $response->assertStatus(429);

        // Clear rate limiter (simulating time passage)
        RateLimiter::clear('127.0.0.1');
        Cache::flush();

        // Should work again
        $response = $this->postJson('/api/results', $payload);
        $response->assertStatus(201)
                ->assertHeader('X-RateLimit-Remaining', '4');
    }

    #[Test]
    public function it_applies_rate_limiting_per_ip_address()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 65.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ];

        // Exhaust rate limit for first IP
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/results', $payload);
        }

        // Verify first IP is rate limited
        $response1 = $this->postJson('/api/results', $payload);
        $response1->assertStatus(429);

        // Simulate different IP address
        $response2 = $this->postJson('/api/results', $payload, [
            'REMOTE_ADDR' => '192.168.1.100'
        ]);
        
        // Different IP should still work
        $response2->assertStatus(201);
    }

    #[Test]
    public function it_doesnt_apply_rate_limiting_to_other_endpoints()
    {
        // Rate limiting should only apply to result submission
        for ($i = 0; $i < 10; $i++) {
            $response = $this->getJson('/api/passages/random');
            $response->assertStatus(200);
        }

        // Leaderboard should also not be rate limited
        for ($i = 0; $i < 10; $i++) {
            $response = $this->getJson('/api/leaderboard');
            $response->assertStatus(200);
        }
    }

    #[Test]
    public function it_handles_concurrent_requests_properly()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 65.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ];

        // Simulate concurrent requests
        $responses = [];
        for ($i = 0; $i < 7; $i++) {
            $responses[] = $this->postJson('/api/results', $payload);
        }

        // First 5 should succeed
        for ($i = 0; $i < 5; $i++) {
            $responses[$i]->assertStatus(201);
        }

        // Last 2 should be rate limited
        $responses[5]->assertStatus(429);
        $responses[6]->assertStatus(429);
    }

    #[Test]
    public function it_allows_valid_requests_after_invalid_ones()
    {
        // Make some invalid requests (these DO count against rate limit for security)
        for ($i = 0; $i < 2; $i++) {
            $invalidResponse = $this->postJson('/api/results', [
                'passage_id' => 999, // Invalid passage
                'wpm' => 65.0,
                'accuracy' => 95.0,
                'duration_ms' => 25000,
            ]);
            $invalidResponse->assertStatus(422);
        }

        // Valid requests should work for remaining limit (3 more)
        $validPayload = [
            'passage_id' => 1,
            'wpm' => 65.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ];

        for ($i = 0; $i < 3; $i++) {
            $response = $this->postJson('/api/results', $validPayload);
            $response->assertStatus(201);
        }

        // 6th total request should be rate limited
        $response = $this->postJson('/api/results', $validPayload);
        $response->assertStatus(429);
    }

    #[Test]
    public function it_provides_meaningful_error_message_for_rate_limit_exceeded()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 65.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ];

        // Exhaust rate limit
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/results', $payload);
        }

        $response = $this->postJson('/api/results', $payload);
        
        $response->assertStatus(429)
                ->assertJson([
                    'message' => 'Too Many Attempts.'
                ]);
    }

    #[Test]
    public function it_handles_rate_limiting_with_anti_cheat_failures()
    {
        // Create requests that will fail anti-cheat but still count towards rate limit
        $cheatPayload = [
            'passage_id' => 1,
            'wpm' => 300.0, // Too high, will trigger anti-cheat
            'accuracy' => 95.0,
            'duration_ms' => 1000, // Too short
        ];

        // Make requests that fail anti-cheat validation
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/results', $cheatPayload);
            $response->assertStatus(422); // Anti-cheat validation failure
        }

        // 6th request should be rate limited, not anti-cheat failure
        $response = $this->postJson('/api/results', $cheatPayload);
        $response->assertStatus(429); // Rate limited, not validation error
    }
}