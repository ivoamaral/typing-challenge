<?php

namespace Tests\Unit;

use App\DTOs\ResultData;
use App\Models\Passage;
use App\Models\Result;
use App\Services\AntiCheatService;
use App\Services\RankingService;
use App\Services\ResultService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ResultServiceTest extends TestCase
{
    use RefreshDatabase;

    private ResultService $resultService;

    protected function setUp(): void
    {
        parent::setUp();
    }

    #[Test]
    public function it_creates_result_successfully_with_valid_data()
    {
        // Create test passage
        $passage = Passage::factory()->create([
            'id' => 1,
            'char_count' => 100,
        ]);

        // Mock the services
        $this->mock(AntiCheatService::class, function ($mock) {
            $mock->shouldReceive('validateOrFail')
                 ->once()
                 ->withAnyArgs()
                 ->andReturn();
        });

        $this->mock(RankingService::class, function ($mock) {
            $mock->shouldReceive('calculateRankingData')
                 ->once()
                 ->andReturn([
                     'rank' => 1,
                     'percentile' => 100,
                     'total_results' => 1,
                 ]);
        });

        $this->resultService = app(ResultService::class);

        // Create test data
        $resultData = new ResultData(
            passageId: 1,
            wpm: 75.0,
            accuracy: 95.0,
            durationMs: 30000,
            keystrokes: [['t' => 100, 'key' => 'a']],
            sourceIp: '127.0.0.1',
            userAgent: 'Test Browser'
        );

        // Execute
        $result = $this->resultService->createResult($resultData);

        // Assertions
        $this->assertArrayHasKey('result', $result);
        $this->assertArrayHasKey('ranking', $result);
        $this->assertInstanceOf(Result::class, $result['result']);

        // Verify database
        $this->assertDatabaseHas('results', [
            'passage_id' => 1,
            'wpm' => 75.0,
            'accuracy' => 95.0,
            'duration_ms' => 30000,
            'source_ip' => '127.0.0.1',
            'user_agent' => 'Test Browser',
        ]);
    }

    #[Test]
    public function it_throws_exception_when_passage_not_found()
    {
        $this->resultService = app(ResultService::class);

        $resultData = new ResultData(
            passageId: 999, // Non-existent passage
            wpm: 75.0,
            accuracy: 95.0,
            durationMs: 30000,
            keystrokes: null,
            sourceIp: '127.0.0.1',
            userAgent: 'Test Browser'
        );

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->resultService->createResult($resultData);
    }

    #[Test]
    public function it_propagates_anti_cheat_validation_failures()
    {
        // Create test passage
        $passage = Passage::factory()->create(['id' => 1]);

        $this->mock(AntiCheatService::class, function ($mock) {
            $mock->shouldReceive('validateOrFail')
                 ->once()
                 ->andThrow(new HttpException(422, 'Invalid WPM'));
        });

        $this->resultService = app(ResultService::class);

        $resultData = new ResultData(
            passageId: 1,
            wpm: 250.0, // Invalid WPM
            accuracy: 95.0,
            durationMs: 30000,
            keystrokes: null,
            sourceIp: '127.0.0.1',
            userAgent: 'Test Browser'
        );

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Invalid WPM');

        $this->resultService->createResult($resultData);

        // Verify no result was created
        $this->assertDatabaseMissing('results', [
            'passage_id' => 1,
        ]);
    }

    #[Test]
    public function it_handles_null_keystrokes_correctly()
    {
        $passage = Passage::factory()->create(['id' => 1]);

        $this->mock(AntiCheatService::class, function ($mock) {
            $mock->shouldReceive('validateOrFail')
                 ->once()
                 ->withAnyArgs()
                 ->andReturn();
        });

        $this->mock(RankingService::class, function ($mock) {
            $mock->shouldReceive('calculateRankingData')
                 ->once()
                 ->andReturn(['rank' => 1, 'percentile' => 100, 'total_results' => 1]);
        });

        $this->resultService = app(ResultService::class);

        $resultData = new ResultData(
            passageId: 1,
            wpm: 75.0,
            accuracy: 95.0,
            durationMs: 30000,
            keystrokes: null, // Null keystrokes
            sourceIp: '127.0.0.1',
            userAgent: 'Test Browser'
        );

        $result = $this->resultService->createResult($resultData);

        $this->assertArrayHasKey('result', $result);
        $this->assertDatabaseHas('results', [
            'passage_id' => 1,
            'keystrokes' => null,
        ]);
    }

    #[Test]
    public function it_stores_keystrokes_as_json_when_provided()
    {
        $passage = Passage::factory()->create(['id' => 1]);

        $keystrokes = [
            ['t' => 100, 'key' => 'h'],
            ['t' => 200, 'key' => 'e'],
            ['t' => 300, 'key' => 'l'],
        ];

        $this->mock(AntiCheatService::class, function ($mock) {
            $mock->shouldReceive('validateOrFail')
                 ->once()
                 ->withAnyArgs()
                 ->andReturn();
        });

        $this->mock(RankingService::class, function ($mock) {
            $mock->shouldReceive('calculateRankingData')
                 ->once()
                 ->andReturn(['rank' => 1, 'percentile' => 100, 'total_results' => 1]);
        });

        $this->resultService = app(ResultService::class);

        $resultData = new ResultData(
            passageId: 1,
            wpm: 75.0,
            accuracy: 95.0,
            durationMs: 30000,
            keystrokes: $keystrokes,
            sourceIp: '127.0.0.1',
            userAgent: 'Test Browser'
        );

        $result = $this->resultService->createResult($resultData);

        $this->assertArrayHasKey('result', $result);
        
        // Check that keystrokes are stored and can be retrieved
        $storedResult = Result::find($result['result']->id);
        $this->assertEquals($keystrokes, $storedResult->keystrokes);
    }
}