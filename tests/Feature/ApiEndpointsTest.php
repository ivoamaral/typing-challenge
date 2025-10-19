<?php

namespace Tests\Feature;

use App\Models\Passage;
use App\Models\Result;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiEndpointsTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        Passage::factory()->create([
            'id' => 1,
            'title' => 'Test Passage',
            'content' => 'This is a test passage for typing practice. It contains exactly one hundred characters including spaces.',
            'char_count' => 100,
        ]);
    }

    #[Test]
    public function it_can_get_random_passage()
    {
        $response = $this->getJson('/api/passages/random');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'id',
                    'title',
                    'content',
                    'char_count',
                    'created_at',
                    'updated_at'
                ])
                ->assertJson([
                    'id' => 1,
                    'title' => 'Test Passage',
                    'char_count' => 100,
                ]);
    }

    #[Test]
    public function it_returns_404_when_no_passages_exist()
    {
        Passage::truncate();

        $response = $this->getJson('/api/passages/random');

        $response->assertStatus(404);
    }

    #[Test]
    public function it_can_submit_valid_typing_result()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 65.5,
            'accuracy' => 95.2,
            'duration_ms' => 45000,
            'keystrokes' => [
                ['t' => 100, 'key' => 'T'],
                ['t' => 250, 'key' => 'h'],
                ['t' => 400, 'key' => 'i'],
                ['t' => 550, 'key' => 's'],
                ['t' => 700, 'key' => ' '],
            ]
        ];

        $response = $this->postJson('/api/results', $payload);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'id',
                    'wpm',
                    'accuracy',
                    'duration_ms',
                    'rank',
                    'percentile',
                    'created_at'
                ])
                ->assertJson([
                    'wpm' => 65.5,
                    'accuracy' => 95.2,
                    'duration_ms' => 45000,
                    'rank' => 1,
                    'percentile' => 100,
                ]);

        $this->assertDatabaseHas('results', [
            'passage_id' => 1,
            'wpm' => 65.5,
            'accuracy' => 95.2,
            'duration_ms' => 45000,
        ]);
    }

    #[Test]
    public function it_validates_required_fields_for_result_submission()
    {
        $response = $this->postJson('/api/results', []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors([
                    'passage_id',
                    'wpm',
                    'accuracy',
                    'duration_ms'
                ]);
    }

    #[Test]
    public function it_validates_wpm_limits()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 250.0, // Above limit
            'accuracy' => 95.2,
            'duration_ms' => 45000,
        ];

        $response = $this->postJson('/api/results', $payload);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['wpm']);
    }

    #[Test]
    public function it_validates_accuracy_limits()
    {
        $payload = [
            'passage_id' => 1,
            'wpm' => 65.5,
            'accuracy' => 105.0, // Above limit
            'duration_ms' => 45000,
        ];

        $response = $this->postJson('/api/results', $payload);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['accuracy']);
    }

    #[Test]
    public function it_rejects_non_existent_passage()
    {
        $payload = [
            'passage_id' => 999,
            'wpm' => 65.5,
            'accuracy' => 95.2,
            'duration_ms' => 45000,
        ];

        $response = $this->postJson('/api/results', $payload);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['passage_id']);
    }

    #[Test]
    public function it_can_get_leaderboard()
    {
        // Create some test results
        Result::factory()->create([
            'passage_id' => 1,
            'wpm' => 80.0,
            'accuracy' => 98.0,
            'duration_ms' => 30000,
        ]);

        Result::factory()->create([
            'passage_id' => 1,
            'wpm' => 70.0,
            'accuracy' => 95.0,
            'duration_ms' => 35000,
        ]);

        $response = $this->getJson('/api/leaderboard');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    '*' => [
                        'id',
                        'wpm',
                        'accuracy',
                        'duration_ms',
                        'created_at'
                    ]
                ]);

        // Verify ordering (highest WPM first)
        $data = $response->json();
        $this->assertEquals(80.0, $data[0]['wpm']);
        $this->assertEquals(70.0, $data[1]['wpm']);
    }

    #[Test]
    public function it_limits_leaderboard_results()
    {
        // Create 25 results
        Result::factory()->count(25)->create(['passage_id' => 1]);

        $response = $this->getJson('/api/leaderboard');

        $response->assertStatus(200);
        $this->assertLessThanOrEqual(20, count($response->json()));
    }

    #[Test]
    public function it_accepts_custom_limit_for_leaderboard()
    {
        Result::factory()->count(15)->create(['passage_id' => 1]);

        $response = $this->getJson('/api/leaderboard?limit=10');

        $response->assertStatus(200);
        $this->assertEquals(10, count($response->json()));
    }

    #[Test]
    public function it_caps_leaderboard_limit_at_100()
    {
        Result::factory()->count(150)->create(['passage_id' => 1]);

        $response = $this->getJson('/api/leaderboard?limit=200');

        $response->assertStatus(200);
        $this->assertLessThanOrEqual(100, count($response->json()));
    }
}