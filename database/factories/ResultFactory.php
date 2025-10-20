<?php

namespace Database\Factories;

use App\Models\Passage;
use App\Models\Result;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Result>
 */
class ResultFactory extends Factory
{
    protected $model = Result::class;

    public function definition(): array
    {
        // Create realistic WPM distribution (most people type between 40-80 WPM)
        $wpm = $this->faker->numberBetween(35, 120);
        
        // Accuracy tends to be higher for slower typists
        $baseAccuracy = max(75, 100 - ($wpm - 40) * 0.2);
        $accuracy = $this->faker->numberBetween(
            max(70, $baseAccuracy - 10), 
            min(100, $baseAccuracy + 5)
        );

        // Duration should be realistic based on passage length and WPM
        $passage = Passage::inRandomOrder()->first() ?? Passage::factory()->create();
        $expectedDurationSec = ($passage->char_count / 5) / ($wpm / 60); // chars/5 = words, wpm/60 = words per second
        $durationMs = (int) ($expectedDurationSec * 1000 * $this->faker->numberBetween(95, 120) / 100); // Add some variance

        return [
            'passage_id' => $passage->id,
            'wpm' => round($wpm, 1),
            'accuracy' => round($accuracy, 1),
            'duration_ms' => max(5000, $durationMs), // Minimum 5 seconds
            'keystrokes' => $this->generateKeystrokes($passage->char_count, $durationMs),
            'source_ip' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
        ];
    }

    /**
     * Generate realistic keystrokes data
     */
    private function generateKeystrokes(int $charCount, int $durationMs): ?array
    {
        // 30% chance of having detailed keystroke data
        if ($this->faker->boolean(30)) {
            return null;
        }

        $keystrokeCount = min($charCount, $this->faker->numberBetween(20, 100));
        $keystrokes = [];
        $currentTime = $this->faker->numberBetween(100, 500); // Start time
        $avgInterval = $durationMs / $keystrokeCount;

        for ($i = 0; $i < $keystrokeCount; $i++) {
            // Add some variance to timing (±30%)
            $interval = $avgInterval * $this->faker->numberBetween(70, 130) / 100;
            $currentTime += max(20, $interval); // Minimum 20ms between keystrokes
            
            $keystrokes[] = [
                't' => (int) $currentTime,
                'key' => $this->faker->randomElement([
                    'a', 'e', 'i', 'o', 'u', 't', 'n', 's', 'h', 'r', 'd', 'l', 'c', 'u', 'f', 'p',
                    'g', 'w', 'y', 'b', 'v', 'k', 'j', 'x', 'q', 'z', ' ', '.', ',', ';'
                ])
            ];
        }

        return $keystrokes;
    }

    /**
     * Create a high-performance result (top 10%)
     */
    public function highPerformance(): static
    {
        return $this->state(function (array $attributes) {
            $wpm = $this->faker->numberBetween(90, 140);
            $accuracy = $this->faker->numberBetween(95, 100);
            
            return [
                'wpm' => $wpm,
                'accuracy' => $accuracy,
            ];
        });
    }

    /**
     * Create a low-performance result (bottom 20%)
     */
    public function lowPerformance(): static
    {
        return $this->state(function (array $attributes) {
            $wpm = $this->faker->numberBetween(20, 45);
            $accuracy = $this->faker->numberBetween(70, 85);
            
            return [
                'wpm' => $wpm,
                'accuracy' => $accuracy,
            ];
        });
    }

    /**
     * Create a result with specific passage
     */
    public function forPassage(Passage $passage): static
    {
        return $this->state(function (array $attributes) use ($passage) {
            $wpm = $this->faker->numberBetween(40, 100);
            $expectedDurationSec = ($passage->char_count / 5) / ($wpm / 60);
            $durationMs = (int) ($expectedDurationSec * 1000);
            
            return [
                'passage_id' => $passage->id,
                'duration_ms' => max(5000, $durationMs),
                'keystrokes' => $this->generateKeystrokes($passage->char_count, $durationMs),
            ];
        });
    }

    /**
     * Create a result without keystrokes
     */
    public function withoutKeystrokes(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'keystrokes' => null,
            ];
        });
    }

    /**
     * Create a result with specific IP (for testing rate limiting)
     */
    public function fromIp(string $ip): static
    {
        return $this->state(function (array $attributes) use ($ip) {
            return [
                'source_ip' => $ip,
            ];
        });
    }

    /**
     * Create a result that would trigger anti-cheat (for testing)
     */
    public function suspicious(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'wpm' => $this->faker->numberBetween(200, 300), // Unrealistic WPM
                'accuracy' => 100.0, // Perfect accuracy with high speed is suspicious
                'duration_ms' => 5000, // Very short duration
                'keystrokes' => $this->generateFastKeystrokes(),
            ];
        });
    }

    /**
     * Generate suspiciously fast keystrokes
     */
    private function generateFastKeystrokes(): array
    {
        $keystrokes = [];
        $currentTime = 100;
        
        for ($i = 0; $i < 30; $i++) {
            $keystrokes[] = [
                't' => $currentTime,
                'key' => chr(97 + ($i % 26)),
            ];
            $currentTime += 10; // 10ms intervals (too fast)
        }
        
        return $keystrokes;
    }
}