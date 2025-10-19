<?php

namespace Tests\Unit;

use App\Http\Resources\ResultResource;
use App\Models\Result;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ResultResourceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_transforms_result_to_correct_format()
    {
        $result = Result::factory()->create([
            'id' => 123,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
        ]);

        $rankingData = [
            'rank' => 5,
            'percentile' => 80,
        ];

        $resource = new ResultResource($result, $rankingData);
        $request = Request::create('/test');

        $array = $resource->toArray($request);

        $this->assertEquals([
            'id' => 123,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
            'rank' => 5,
            'percentile' => 80,
            'created_at' => $result->created_at,
        ], $array);
    }

    /** @test */
    public function it_ensures_wpm_is_float()
    {
        $result = Result::factory()->create(['wpm' => '75']);

        $resource = new ResultResource($result, []);
        $request = Request::create('/test');

        $array = $resource->toArray($request);

        $this->assertIsFloat($array['wpm']);
        $this->assertEquals(75.0, $array['wpm']);
    }

    /** @test */
    public function it_ensures_accuracy_is_float()
    {
        $result = Result::factory()->create(['accuracy' => '95']);

        $resource = new ResultResource($result, []);
        $request = Request::create('/test');

        $array = $resource->toArray($request);

        $this->assertIsFloat($array['accuracy']);
        $this->assertEquals(95.0, $array['accuracy']);
    }

    /** @test */
    public function it_handles_missing_ranking_data()
    {
        $result = Result::factory()->create([
            'id' => 456,
            'wpm' => 60.0,
            'accuracy' => 88.5,
            'duration_ms' => 45000,
        ]);

        $resource = new ResultResource($result, []);
        $request = Request::create('/test');

        $array = $resource->toArray($request);

        $this->assertEquals([
            'id' => 456,
            'wpm' => 60.0,
            'accuracy' => 88.5,
            'duration_ms' => 45000,
            'rank' => null,
            'percentile' => null,
            'created_at' => $result->created_at,
        ], $array);
    }

    /** @test */
    public function it_handles_partial_ranking_data()
    {
        $result = Result::factory()->create();

        $partialRankingData = [
            'rank' => 10,
            // Missing percentile
        ];

        $resource = new ResultResource($result, $partialRankingData);
        $request = Request::create('/test');

        $array = $resource->toArray($request);

        $this->assertEquals(10, $array['rank']);
        $this->assertNull($array['percentile']);
    }

    /** @test */
    public function it_handles_zero_values_correctly()
    {
        $result = Result::factory()->create([
            'wpm' => 0.0,
            'accuracy' => 0.0,
            'duration_ms' => 1000,
        ]);

        $rankingData = [
            'rank' => 1,
            'percentile' => 0,
        ];

        $resource = new ResultResource($result, $rankingData);
        $request = Request::create('/test');

        $array = $resource->toArray($request);

        $this->assertEquals(0.0, $array['wpm']);
        $this->assertEquals(0.0, $array['accuracy']);
        $this->assertEquals(1, $array['rank']);
        $this->assertEquals(0, $array['percentile']);
    }

    /** @test */
    public function it_preserves_precision_for_decimal_values()
    {
        $result = Result::factory()->create([
            'wpm' => 75.123456,
            'accuracy' => 95.987654,
        ]);

        $resource = new ResultResource($result, []);
        $request = Request::create('/test');

        $array = $resource->toArray($request);

        $this->assertEquals(75.123456, $array['wpm']);
        $this->assertEquals(95.987654, $array['accuracy']);
    }

    /** @test */
    public function it_formats_created_at_correctly()
    {
        $result = Result::factory()->create();

        $resource = new ResultResource($result, []);
        $request = Request::create('/test');

        $array = $resource->toArray($request);

        $this->assertNotNull($array['created_at']);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $array['created_at']);
    }

    /** @test */
    public function it_excludes_sensitive_data()
    {
        $result = Result::factory()->create([
            'source_ip' => '192.168.1.100',
            'user_agent' => 'Mozilla/5.0',
            'keystrokes' => [['t' => 100, 'key' => 'a']],
        ]);

        $resource = new ResultResource($result, []);
        $request = Request::create('/test');

        $array = $resource->toArray($request);

        $this->assertArrayNotHasKey('source_ip', $array);
        $this->assertArrayNotHasKey('user_agent', $array);
        $this->assertArrayNotHasKey('keystrokes', $array);
        $this->assertArrayNotHasKey('passage_id', $array);
    }

    /** @test */
    public function it_handles_large_numbers_correctly()
    {
        $result = Result::factory()->create([
            'id' => 999999999,
            'duration_ms' => 899999,
        ]);

        $rankingData = [
            'rank' => 1000000,
            'percentile' => 100,
        ];

        $resource = new ResultResource($result, $rankingData);
        $request = Request::create('/test');

        $array = $resource->toArray($request);

        $this->assertEquals(999999999, $array['id']);
        $this->assertEquals(899999, $array['duration_ms']);
        $this->assertEquals(1000000, $array['rank']);
        $this->assertEquals(100, $array['percentile']);
    }

    /** @test */
    public function it_works_with_json_serialization()
    {
        $result = Result::factory()->create([
            'wpm' => 85.7,
            'accuracy' => 97.3,
            'duration_ms' => 25000,
        ]);

        $rankingData = [
            'rank' => 3,
            'percentile' => 92,
        ];

        $resource = new ResultResource($result, $rankingData);
        $request = Request::create('/test');

        $json = json_encode($resource->toArray($request));
        $decodedData = json_decode($json, true);

        $this->assertEquals(85.7, $decodedData['wpm']);
        $this->assertEquals(97.3, $decodedData['accuracy']);
        $this->assertEquals(25000, $decodedData['duration_ms']);
        $this->assertEquals(3, $decodedData['rank']);
        $this->assertEquals(92, $decodedData['percentile']);
    }

    /** @test */
    public function it_maintains_consistent_structure()
    {
        $result1 = Result::factory()->create();
        $result2 = Result::factory()->create();

        $resource1 = new ResultResource($result1, ['rank' => 1, 'percentile' => 100]);
        $resource2 = new ResultResource($result2, []);

        $request = Request::create('/test');

        $array1 = $resource1->toArray($request);
        $array2 = $resource2->toArray($request);

        // Both should have the same keys
        $this->assertEquals(array_keys($array1), array_keys($array2));

        $expectedKeys = ['id', 'wpm', 'accuracy', 'duration_ms', 'rank', 'percentile', 'created_at'];
        $this->assertEquals($expectedKeys, array_keys($array1));
        $this->assertEquals($expectedKeys, array_keys($array2));
    }

    /** @test */
    public function it_handles_constructor_with_only_result()
    {
        $result = Result::factory()->create();

        // Test constructor with only result parameter
        $resource = new ResultResource($result);
        $request = Request::create('/test');

        $array = $resource->toArray($request);

        $this->assertNull($array['rank']);
        $this->assertNull($array['percentile']);
        $this->assertNotNull($array['id']);
        $this->assertNotNull($array['wpm']);
        $this->assertNotNull($array['accuracy']);
        $this->assertNotNull($array['duration_ms']);
    }
}