<?php

namespace App\Services;

use App\DTOs\ResultData;
use App\Exceptions\AntiCheatException;
use App\Models\Passage;
use App\Models\Result;

/**
 * Service responsible for managing typing test results.
 * Handles creation, validation, and orchestration of result processing.
 */
class ResultService
{
    public function __construct(
        private readonly AntiCheatService $antiCheatService,
        private readonly RankingService $rankingService,
    ) {}

    /**
     * Create a new typing test result with full validation and ranking calculation.
     */
    public function createResult(ResultData $resultData): array
    {
        $passage = Passage::findOrFail($resultData->passageId);

        try {
            $this->antiCheatService->validateOrFail(
                $passage,
                $resultData->wpm,
                $resultData->accuracy,
                $resultData->durationMs,
                $resultData->keystrokes
            );
        } catch (AntiCheatException $e) {
            abort(422, $e->getMessage());
        }

        $result = Result::create($resultData->toArray());

        $rankingData = $this->rankingService->calculateRankingData($result);

        return [
            'result' => $result,
            'ranking' => $rankingData,
        ];
    }
}
