<?php

namespace Tests\Unit;

use App\Services\AntiCheatService;
use App\Models\Passage;
use App\Exceptions\AntiCheatException;
use PHPUnit\Framework\TestCase;

class AntiCheatServiceTest extends TestCase
{
    private AntiCheatService $service;
    private Passage $passage;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->service = new AntiCheatService();
        
        // Create a mock passage with specific attributes
        $this->passage = new Passage();
        $this->passage->char_count = 100;
        $this->passage->word_count = 20;
    }

    /** @test */
    public function it_accepts_valid_typing_results()
    {
        // Valid data should not throw any exception
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 95.0,
            durationMs: 15000,
            keystrokes: null
        );
        
        $this->assertTrue(true); // Test passes if no exception is thrown
    }

    /** @test */
    public function it_rejects_wpm_above_maximum_limit()
    {
        $this->expectException(AntiCheatException::class);
        $this->expectExceptionMessage('Invalid WPM: 250.0. Must be between 0.0 and 220.0.');
        
        $this->service->validateOrFail(
            $this->passage,
            wpm: 250.0,
            accuracy: 95.0,
            durationMs: 15000
        );
    }

    /** @test */
    public function it_rejects_negative_wpm()
    {
        $this->expectException(AntiCheatException::class);
        $this->expectExceptionMessage('Invalid WPM: -10.0. Must be between 0.0 and 220.0.');
        
        $this->service->validateOrFail(
            $this->passage,
            wpm: -10.0,
            accuracy: 95.0,
            durationMs: 15000
        );
    }

    /** @test */
    public function it_rejects_accuracy_above_maximum()
    {
        $this->expectException(AntiCheatException::class);
        $this->expectExceptionMessage('Invalid accuracy: 105.0%. Must be between 0.0% and 100.0%.');
        
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 105.0,
            durationMs: 15000
        );
    }

    /** @test */
    public function it_rejects_negative_accuracy()
    {
        $this->expectException(AntiCheatException::class);
        $this->expectExceptionMessage('Invalid accuracy: -5.0%. Must be between 0.0% and 100.0%.');
        
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: -5.0,
            durationMs: 15000
        );
    }

    /** @test */
    public function it_rejects_duration_too_short_for_passage_length()
    {
        $this->expectException(AntiCheatException::class);
        $this->expectExceptionMessage('Duration too short: 5000ms. Minimum expected: 12500ms for 100 characters.');
        
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 95.0,
            durationMs: 5000
        );
    }

    /** @test */
    public function it_calculates_minimum_duration_correctly()
    {
        // For 100 characters at max 8 chars/second = 12.5 seconds = 12500ms minimum
        $this->expectException(AntiCheatException::class);
        $this->expectExceptionMessage('Duration too short: 12000ms. Minimum expected: 12500ms for 100 characters.');
        
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 95.0,
            durationMs: 12000
        );
    }

    /** @test */
    public function it_accepts_minimum_duration()
    {
        // Exactly at minimum should pass
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 95.0,
            durationMs: 12500
        );
        
        $this->assertTrue(true);
    }

    /** @test */
    public function it_skips_keystroke_validation_when_no_keystrokes_provided()
    {
        // Should not throw exception when no keystrokes provided
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 95.0,
            durationMs: 15000,
            keystrokes: null
        );
        
        $this->assertTrue(true);
    }

    /** @test */
    public function it_skips_keystroke_validation_when_insufficient_keystrokes()
    {
        // Should not throw exception when less than 20 keystrokes
        $keystrokes = [
            ['t' => 100],
            ['t' => 150],
            ['t' => 200],
        ];
        
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 95.0,
            durationMs: 15000,
            keystrokes: $keystrokes
        );
        
        $this->assertTrue(true);
    }

    /** @test */
    public function it_rejects_unrealistic_keystroke_timing()
    {
        // Create keystrokes with very fast intervals (< 20ms average)
        $keystrokes = [];
        for ($i = 0; $i < 25; $i++) {
            $keystrokes[] = ['t' => $i * 10]; // 10ms intervals - too fast
        }
        
        $this->expectException(AntiCheatException::class);
        $this->expectExceptionMessage('Unrealistic keystroke timing: 10.0ms average interval. Minimum: 20ms.');
        
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 95.0,
            durationMs: 15000,
            keystrokes: $keystrokes
        );
    }

    /** @test */
    public function it_accepts_realistic_keystroke_timing()
    {
        // Create keystrokes with realistic intervals (>= 20ms average)
        $keystrokes = [];
        for ($i = 0; $i < 25; $i++) {
            $keystrokes[] = ['t' => $i * 50]; // 50ms intervals - realistic
        }
        
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 95.0,
            durationMs: 15000,
            keystrokes: $keystrokes
        );
        
        $this->assertTrue(true);
    }

    /** @test */
    public function it_handles_edge_case_of_exactly_20_keystrokes()
    {
        // Test boundary condition of exactly minimum keystroke count
        $keystrokes = [];
        for ($i = 0; $i < 20; $i++) {
            $keystrokes[] = ['t' => $i * 50]; // Realistic timing
        }
        
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 95.0,
            durationMs: 15000,
            keystrokes: $keystrokes
        );
        
        $this->assertTrue(true);
    }

    /** @test */
    public function it_validates_boundary_values_for_wpm()
    {
        // Test exactly at maximum WPM
        $this->service->validateOrFail(
            $this->passage,
            wpm: 220.0,
            accuracy: 95.0,
            durationMs: 15000
        );
        
        // Test exactly at minimum WPM
        $this->service->validateOrFail(
            $this->passage,
            wpm: 0.0,
            accuracy: 95.0,
            durationMs: 60000 // Very slow
        );
        
        $this->assertTrue(true);
    }

    /** @test */
    public function it_validates_boundary_values_for_accuracy()
    {
        // Test exactly at maximum accuracy
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 100.0,
            durationMs: 15000
        );
        
        // Test exactly at minimum accuracy
        $this->service->validateOrFail(
            $this->passage,
            wpm: 60.0,
            accuracy: 0.0,
            durationMs: 15000
        );
        
        $this->assertTrue(true);
    }

    /** @test */
    public function it_handles_very_short_passages()
    {
        $shortPassage = new Passage();
        $shortPassage->char_count = 10;
        
        $this->service->validateOrFail(
            $shortPassage,
            wpm: 60.0,
            accuracy: 95.0,
            durationMs: 2000 // 2 seconds for 10 characters
        );
        
        $this->assertTrue(true);
    }

    /** @test */
    public function it_handles_very_long_passages()
    {
        $longPassage = new Passage();
        $longPassage->char_count = 1000;
        
        $this->service->validateOrFail(
            $longPassage,
            wpm: 60.0,
            accuracy: 95.0,
            durationMs: 130000 // Over 2 minutes for 1000 characters
        );
        
        $this->assertTrue(true);
    }
}