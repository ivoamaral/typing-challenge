<?php

namespace App\Services;

use App\Models\Passage;
use App\Exceptions\AntiCheatException;

/**
 * Service responsible for detecting possible cheating attempts
 * in typing tests through multiple validations.
 */
class AntiCheatService
{
    // WPM (Words Per Minute) limits
    private const MIN_WPM = 0.0;
    private const MAX_WPM = 220.0; // World record is ~212 WPM
    
    // Accuracy limits
    private const MIN_ACCURACY = 0.0;
    private const MAX_ACCURACY = 100.0;
    
    // Timing configurations
    private const CHARS_PER_SECOND_THRESHOLD = 8; // Maximum 8 characters per second
    private const MIN_KEYSTROKE_INTERVAL_MS = 20; // Minimum 20ms between keystrokes
    private const MIN_KEYSTROKES_FOR_TIMING_ANALYSIS = 20;

    /**
     * Validates if typing test results are legitimate.
     * Throws an HTTP 422 exception if any validation fails.
     */
    public function validateOrFail(
        Passage $passage, 
        float $wpm, 
        float $accuracy, 
        int $durationMs, 
        ?array $keystrokes = null
    ): void {
        $this->validateWpm($wpm);
        $this->validateAccuracy($accuracy);
        $this->validateDuration($passage, $durationMs);
        $this->validateKeystrokeTiming($keystrokes);
    }

    /**
     * Validates if WPM is within acceptable limits.
     */
    private function validateWpm(float $wpm): void
    {
        if ($wpm < self::MIN_WPM || $wpm > self::MAX_WPM) {
            throw new AntiCheatException(sprintf(
                'Invalid WPM: %.1f. Must be between %.1f and %.1f.',
                $wpm,
                self::MIN_WPM,
                self::MAX_WPM
            ));
        }
    }

    /**
     * Validates if accuracy is within acceptable limits.
     */
    private function validateAccuracy(float $accuracy): void
    {
        if ($accuracy < self::MIN_ACCURACY || $accuracy > self::MAX_ACCURACY) {
            throw new AntiCheatException(sprintf(
                'Invalid accuracy: %.1f%%. Must be between %.1f%% and %.1f%%.',
                $accuracy,
                self::MIN_ACCURACY,
                self::MAX_ACCURACY
            ));
        }
    }

    /**
     * Validates if test duration is realistic for the text length.
     * Prevents someone from completing a very long text in too short a time.
     */
    private function validateDuration(Passage $passage, int $durationMs): void
    {
        $minDurationMs = $this->calculateMinimumDuration($passage->char_count);
        
        if ($durationMs < $minDurationMs) {
            throw new AntiCheatException(sprintf(
                'Duration too short: %dms. Minimum expected: %dms for %d characters.',
                $durationMs,
                $minDurationMs,
                $passage->char_count
            ));
        }
    }

    /**
     * Calculates the minimum duration needed to type a text.
     * Based on a maximum sustained typing speed.
     */
    private function calculateMinimumDuration(int $charCount): int
    {
        return (int) ceil(($charCount / self::CHARS_PER_SECOND_THRESHOLD) * 1000);
    }

    /**
     * Validates the timing between keystrokes to detect
     * impossible speeds that cannot be achieved by humans.
     */
    private function validateKeystrokeTiming(?array $keystrokes): void
    {
        if (!$keystrokes || count($keystrokes) < self::MIN_KEYSTROKES_FOR_TIMING_ANALYSIS) {
            return; // Not enough data for analysis
        }

        $averageInterval = $this->calculateAverageKeystrokeInterval($keystrokes);
        
        if ($averageInterval < self::MIN_KEYSTROKE_INTERVAL_MS) {
            throw new AntiCheatException(sprintf(
                'Unrealistic keystroke timing: %.1fms average interval. Minimum: %dms.',
                $averageInterval,
                self::MIN_KEYSTROKE_INTERVAL_MS
            ));
        }
    }

    /**
     * Calculates the average interval between keystrokes.
     */
    private function calculateAverageKeystrokeInterval(array $keystrokes): float
    {
        $timestamps = array_column($keystrokes, 't');
        sort($timestamps);
        
        $intervals = [];
        for ($i = 1; $i < count($timestamps); $i++) {
            $intervals[] = $timestamps[$i] - $timestamps[$i - 1];
        }
        
        return count($intervals) > 0 
            ? array_sum($intervals) / count($intervals) 
            : 0.0;
    }
}