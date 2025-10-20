<?php

namespace App\Services;

use App\Models\Result;

/**
 * Service responsible for calculating rankings and percentiles
 * for typing test results.
 */
class RankingService
{
    /**
     * Calculate the rank and percentile for a given result.
     */
    public function calculateRankingData(Result $result): array
    {
        $betterResultsCount = $this->countBetterResults($result);
        $rank = $betterResultsCount + 1;
        $totalResults = Result::count();
        $percentile = $this->calculatePercentile($rank, $totalResults);

        return [
            'rank' => $rank,
            'percentile' => $percentile,
            'total_results' => $totalResults,
        ];
    }

    /**
     * Count how many results are better than the given result.
     * Better results are ranked by: WPM (higher is better) -> Accuracy (higher is better) -> Duration (lower is better)
     * For tied results, older results rank higher.
     */
    private function countBetterResults(Result $result): int
    {
        return Result::where(function ($query) use ($result) {
            // Results with higher WPM
            $query->where('wpm', '>', $result->wpm)
                  // Results with same WPM but higher accuracy
                  ->orWhere(function ($subQuery) use ($result) {
                      $subQuery->where('wpm', $result->wpm)
                               ->where('accuracy', '>', $result->accuracy);
                  })
                  // Results with same WPM and accuracy but shorter duration
                  ->orWhere(function ($subQuery) use ($result) {
                      $subQuery->where('wpm', $result->wpm)
                               ->where('accuracy', $result->accuracy)
                               ->where('duration_ms', '<', $result->duration_ms);
                  })
                  // Results with identical stats but created earlier (older results rank higher)
                  ->orWhere(function ($subQuery) use ($result) {
                      $subQuery->where('wpm', $result->wpm)
                               ->where('accuracy', $result->accuracy)
                               ->where('duration_ms', $result->duration_ms)
                               ->where('id', '<', $result->id);
                  });
        })->count();
    }

    /**
     * Calculate percentile based on rank and total count.
     * Returns the percentage of results that this result is better than or equal to.
     */
    private function calculatePercentile(int $rank, int $totalResults): int
    {
        if ($totalResults === 0) {
            return 0;
        }

        return (int) round(100 * (1 - ($rank - 1) / $totalResults));
    }
}