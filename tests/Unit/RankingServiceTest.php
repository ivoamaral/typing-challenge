<?php

namespace Tests\Unit;

use App\Models\Result;
use App\Services\RankingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RankingServiceTest extends TestCase
{
    use RefreshDatabase;

    private RankingService $rankingService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->rankingService = new RankingService();
    }

    #[Test]
    public function it_calculates_rank_1_for_best_result_when_database_is_empty()
    {
        $result = Result::factory()->create([
            'wpm' => 80.0,
            'accuracy' => 95.0,
            'duration_ms' => 30000,
        ]);

        $ranking = $this->rankingService->calculateRankingData($result);

        $this->assertEquals(1, $ranking['rank']);
        $this->assertEquals(100, $ranking['percentile']);
        $this->assertEquals(1, $ranking['total_results']);
    }

    #[Test]
    public function it_ranks_by_wpm_primarily()
    {
        // Create existing results
        Result::factory()->create(['wpm' => 100.0, 'accuracy' => 90.0, 'duration_ms' => 25000]);
        Result::factory()->create(['wpm' => 90.0, 'accuracy' => 95.0, 'duration_ms' => 20000]);
        Result::factory()->create(['wpm' => 80.0, 'accuracy' => 98.0, 'duration_ms' => 15000]);

        // Test result with medium WPM
        $result = Result::factory()->create([
            'wpm' => 85.0,
            'accuracy' => 92.0,
            'duration_ms' => 30000,
        ]);

        $ranking = $this->rankingService->calculateRankingData($result);

        // Should rank 3rd (after 100 WPM and 90 WPM)
        $this->assertEquals(3, $ranking['rank']);
        $this->assertEquals(50, $ranking['percentile']); // 2 out of 4 results are worse
    }

    #[Test]
    public function it_ranks_by_accuracy_when_wpm_is_same()
    {
        // Create existing results with same WPM
        Result::factory()->create(['wpm' => 80.0, 'accuracy' => 98.0, 'duration_ms' => 25000]);
        Result::factory()->create(['wpm' => 80.0, 'accuracy' => 90.0, 'duration_ms' => 20000]);

        // Test result with same WPM, medium accuracy
        $result = Result::factory()->create([
            'wpm' => 80.0,
            'accuracy' => 95.0,
            'duration_ms' => 30000,
        ]);

        $ranking = $this->rankingService->calculateRankingData($result);

        // Should rank 2nd (after 98% accuracy)
        $this->assertEquals(2, $ranking['rank']);
        $this->assertEquals(67, $ranking['percentile']); // 1 out of 3 results are worse
    }

    #[Test]
    public function it_ranks_by_duration_when_wpm_and_accuracy_are_same()
    {
        // Create existing results with same WPM and accuracy
        Result::factory()->create(['wpm' => 80.0, 'accuracy' => 95.0, 'duration_ms' => 20000]);
        Result::factory()->create(['wpm' => 80.0, 'accuracy' => 95.0, 'duration_ms' => 35000]);

        // Test result with same WPM and accuracy, medium duration
        $result = Result::factory()->create([
            'wpm' => 80.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ]);

        $ranking = $this->rankingService->calculateRankingData($result);

        // Should rank 2nd (after 20000ms duration, before 35000ms)
        $this->assertEquals(2, $ranking['rank']);
        $this->assertEquals(67, $ranking['percentile']);
    }

    #[Test]
    public function it_handles_identical_results_correctly()
    {
        // Create identical results
        Result::factory()->create(['wpm' => 80.0, 'accuracy' => 95.0, 'duration_ms' => 25000]);
        Result::factory()->create(['wpm' => 80.0, 'accuracy' => 95.0, 'duration_ms' => 25000]);

        // Test identical result
        $result = Result::factory()->create([
            'wpm' => 80.0,
            'accuracy' => 95.0,
            'duration_ms' => 25000,
        ]);

        $ranking = $this->rankingService->calculateRankingData($result);

        // Should rank 3rd (tied results rank after existing ones)
        $this->assertEquals(3, $ranking['rank']);
        $this->assertEquals(33, $ranking['percentile']); // 0 out of 3 results are worse
    }

    #[Test]
    public function it_calculates_percentile_correctly_for_various_scenarios()
    {
        // Create 9 other results so we have 10 total
        for ($i = 1; $i <= 9; $i++) {
            Result::factory()->create([
                'wpm' => 50.0 + $i, // 51-59 WPM
                'accuracy' => 90.0,
                'duration_ms' => 30000,
            ]);
        }

        // Test result that should be rank 1 (best)
        $bestResult = Result::factory()->create([
            'wpm' => 100.0,
            'accuracy' => 95.0,
            'duration_ms' => 20000,
        ]);

        $ranking = $this->rankingService->calculateRankingData($bestResult);
        $this->assertEquals(1, $ranking['rank']);
        $this->assertEquals(100, $ranking['percentile']);

        // Test result that should be rank 7 (middle)
        $middleResult = Result::factory()->create([
            'wpm' => 54.5, // Different from existing results to avoid ties
            'accuracy' => 90.0,
            'duration_ms' => 30000,
        ]);

        $ranking = $this->rankingService->calculateRankingData($middleResult);
        $this->assertEquals(7, $ranking['rank']);
        $this->assertEquals(45, $ranking['percentile']); // 6 out of 11 results are better
    }

    #[Test]
    public function it_handles_edge_case_with_no_other_results()
    {
        $result = Result::factory()->create([
            'wpm' => 60.0,
            'accuracy' => 90.0,
            'duration_ms' => 40000,
        ]);

        $ranking = $this->rankingService->calculateRankingData($result);

        $this->assertEquals(1, $ranking['rank']);
        $this->assertEquals(100, $ranking['percentile']);
        $this->assertEquals(1, $ranking['total_results']);
    }

    #[Test]
    public function it_calculates_percentile_as_zero_when_result_is_worst()
    {
        // Create better results
        Result::factory()->create(['wpm' => 100.0, 'accuracy' => 98.0, 'duration_ms' => 20000]);
        Result::factory()->create(['wpm' => 90.0, 'accuracy' => 95.0, 'duration_ms' => 25000]);
        Result::factory()->create(['wpm' => 80.0, 'accuracy' => 92.0, 'duration_ms' => 30000]);

        // Create worst result
        $worstResult = Result::factory()->create([
            'wpm' => 30.0,
            'accuracy' => 70.0,
            'duration_ms' => 60000,
        ]);

        $ranking = $this->rankingService->calculateRankingData($worstResult);

        $this->assertEquals(4, $ranking['rank']);
        $this->assertEquals(25, $ranking['percentile']); // 0 out of 4 results are worse
    }

    #[Test]
    public function it_handles_large_dataset_efficiently()
    {
        // Create 100 results with random data
        Result::factory()->count(100)->create();

        $testResult = Result::factory()->create([
            'wpm' => 85.0,
            'accuracy' => 95.0,
            'duration_ms' => 30000,
        ]);

        $ranking = $this->rankingService->calculateRankingData($testResult);

        $this->assertIsInt($ranking['rank']);
        $this->assertGreaterThanOrEqual(1, $ranking['rank']);
        $this->assertLessThanOrEqual(101, $ranking['rank']);
        $this->assertIsInt($ranking['percentile']);
        $this->assertGreaterThanOrEqual(0, $ranking['percentile']);
        $this->assertLessThanOrEqual(100, $ranking['percentile']);
        $this->assertEquals(101, $ranking['total_results']);
    }

    #[Test]
    public function it_calculates_correct_percentile_for_middle_ranks()
    {
        // Create 4 other results (total will be 5)
        Result::factory()->create(['wpm' => 100.0]);
        Result::factory()->create(['wpm' => 90.0]);
        Result::factory()->create(['wpm' => 70.0]);
        Result::factory()->create(['wpm' => 60.0]);

        // This result should be rank 3 out of 5
        $result = Result::factory()->create(['wpm' => 80.0]);

        $ranking = $this->rankingService->calculateRankingData($result);

        $this->assertEquals(3, $ranking['rank']);
        // Percentile = 100 * (1 - (rank - 1) / total) = 100 * (1 - 2/5) = 60
        $this->assertEquals(60, $ranking['percentile']);
    }

    #[Test]
    public function it_maintains_ranking_consistency_across_multiple_calls()
    {
        // Create some baseline results
        Result::factory()->count(5)->create();

        $result = Result::factory()->create([
            'wpm' => 75.0,
            'accuracy' => 93.0,
            'duration_ms' => 35000,
        ]);

        // Calculate ranking twice
        $ranking1 = $this->rankingService->calculateRankingData($result);
        $ranking2 = $this->rankingService->calculateRankingData($result);

        $this->assertEquals($ranking1['rank'], $ranking2['rank']);
        $this->assertEquals($ranking1['percentile'], $ranking2['percentile']);
        $this->assertEquals($ranking1['total_results'], $ranking2['total_results']);
    }
}