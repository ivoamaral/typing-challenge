<?php

namespace Tests\Unit;

use App\Http\Requests\StoreResultRequest;
use App\Models\Passage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StoreResultRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test passage
        Passage::factory()->create(['id' => 1]);
    }

    #[Test]
    public function it_passes_validation_with_valid_data()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
            'keystrokes' => [
                ['t' => 100, 'key' => 'h'],
                ['t' => 200, 'key' => 'e'],
            ]
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_requires_passage_id()
    {
        $data = [
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('passage_id'));
    }

    #[Test]
    public function it_validates_passage_exists()
    {
        $data = [
            'passage_id' => 999, // Non-existent
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('passage_id'));
        $this->assertStringContainsString('invalid', $validator->errors()->first('passage_id'));
    }

    #[Test]
    public function it_requires_wpm()
    {
        $data = [
            'passage_id' => 1,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('wpm'));
    }

    #[Test]
    public function it_validates_wpm_is_numeric()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 'not-a-number',
            'accuracy' => 95.2,
            'duration_ms' => 30000,
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('wpm'));
        $this->assertStringContainsString('number', $validator->errors()->first('wpm'));
    }

    #[Test]
    public function it_validates_wpm_minimum_value()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => -5.0,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('wpm'));
        $this->assertStringContainsString('at least 0', $validator->errors()->first('wpm'));
    }

    #[Test]
    public function it_validates_wpm_maximum_value()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 250.0,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('wpm'));
        $this->assertStringContainsString('not be greater than 220', $validator->errors()->first('wpm'));
    }

    #[Test]
    public function it_accepts_boundary_wpm_values()
    {
        // Test minimum boundary
        $data1 = [
            'passage_id' => 1,
            'wpm' => 0.0,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
        ];

        $request = new StoreResultRequest();
        $validator1 = Validator::make($data1, $request->rules());
        $this->assertTrue($validator1->passes());

        // Test maximum boundary
        $data2 = [
            'passage_id' => 1,
            'wpm' => 220.0,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
        ];

        $validator2 = Validator::make($data2, $request->rules());
        $this->assertTrue($validator2->passes());
    }

    #[Test]
    public function it_requires_accuracy()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'duration_ms' => 30000,
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('accuracy'));
    }

    #[Test]
    public function it_validates_accuracy_is_numeric()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 'invalid',
            'duration_ms' => 30000,
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('accuracy'));
        $this->assertStringContainsString('number', $validator->errors()->first('accuracy'));
    }

    #[Test]
    public function it_validates_accuracy_range()
    {
        // Test below minimum
        $data1 = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => -5.0,
            'duration_ms' => 30000,
        ];

        $request = new StoreResultRequest();
        $validator1 = Validator::make($data1, $request->rules());
        $this->assertFalse($validator1->passes());
        $this->assertTrue($validator1->errors()->has('accuracy'));

        // Test above maximum
        $data2 = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 105.0,
            'duration_ms' => 30000,
        ];

        $validator2 = Validator::make($data2, $request->rules());
        $this->assertFalse($validator2->passes());
        $this->assertTrue($validator2->errors()->has('accuracy'));
    }

    #[Test]
    public function it_accepts_boundary_accuracy_values()
    {
        // Test minimum boundary
        $data1 = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 0.0,
            'duration_ms' => 30000,
        ];

        $request = new StoreResultRequest();
        $validator1 = Validator::make($data1, $request->rules());
        $this->assertTrue($validator1->passes());

        // Test maximum boundary
        $data2 = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 100.0,
            'duration_ms' => 30000,
        ];

        $validator2 = Validator::make($data2, $request->rules());
        $this->assertTrue($validator2->passes());
    }

    #[Test]
    public function it_requires_duration_ms()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('duration_ms'));
    }

    #[Test]
    public function it_validates_duration_ms_is_integer()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 'invalid',
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('duration_ms'));
        $this->assertStringContainsString('integer', $validator->errors()->first('duration_ms'));
    }

    #[Test]
    public function it_validates_duration_ms_minimum()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 500, // Below minimum
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('duration_ms'));
        $this->assertStringContainsString('at least 1000', $validator->errors()->first('duration_ms'));
    }

    #[Test]
    public function it_validates_duration_ms_maximum()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 1000000, // Above maximum (15 minutes)
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('duration_ms'));
        $this->assertStringContainsString('not be greater than 900000', $validator->errors()->first('duration_ms'));
    }

    #[Test]
    public function it_accepts_boundary_duration_values()
    {
        // Test minimum boundary
        $data1 = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 1000,
        ];

        $request = new StoreResultRequest();
        $validator1 = Validator::make($data1, $request->rules());
        $this->assertTrue($validator1->passes());

        // Test maximum boundary
        $data2 = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 900000,
        ];

        $validator2 = Validator::make($data2, $request->rules());
        $this->assertTrue($validator2->passes());
    }

    #[Test]
    public function it_allows_null_keystrokes()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
            'keystrokes' => null,
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_validates_keystrokes_is_array_when_provided()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
            'keystrokes' => 'not-an-array',
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('keystrokes'));
        $this->assertStringContainsString('array', $validator->errors()->first('keystrokes'));
    }

    #[Test]
    public function it_validates_keystrokes_maximum_count()
    {
        $keystrokes = [];
        for ($i = 0; $i < 6000; $i++) { // Exceed maximum of 5000
            $keystrokes[] = ['t' => $i * 10, 'key' => 'a'];
        }

        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
            'keystrokes' => $keystrokes,
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('keystrokes'));
        $this->assertStringContainsString('not have more than 5000', $validator->errors()->first('keystrokes'));
    }

    #[Test]
    public function it_accepts_empty_keystrokes_array()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
            'keystrokes' => [],
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_valid_keystrokes_array()
    {
        $data = [
            'passage_id' => 1,
            'wpm' => 75.5,
            'accuracy' => 95.2,
            'duration_ms' => 30000,
            'keystrokes' => [
                ['t' => 100, 'key' => 'h'],
                ['t' => 200, 'key' => 'e'],
                ['t' => 300, 'key' => 'l'],
                ['t' => 400, 'key' => 'l'],
                ['t' => 500, 'key' => 'o'],
            ],
        ];

        $request = new StoreResultRequest();
        $validator = Validator::make($data, $request->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_always_authorizes_requests()
    {
        $request = new StoreResultRequest();
        $this->assertTrue($request->authorize());
    }
}