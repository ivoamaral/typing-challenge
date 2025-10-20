<?php

namespace Database\Factories;

use App\Models\Passage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Passage>
 */
class PassageFactory extends Factory
{
    protected $model = Passage::class;

    public function definition(): array
    {
        $paragraphs = $this->faker->paragraphs(mt_rand(3, 7));
        $text = implode(' ', $paragraphs);

        $words = preg_split('/\s+/', trim($text));
        $words = array_slice($words, 0, mt_rand(100, 200));
        $content = trim(implode(' ', $words));

        return [
            'title' => $this->faker->sentence(mt_rand(2, 5)),
            'content' => $content,
            'word_count' => str_word_count($content),
            'char_count' => mb_strlen($content),
        ];
    }

    public function short(): self
    {
        return $this->state(function () {
            $p = $this->faker->paragraphs(2, true);
            $w = preg_split('/\s+/', trim($p));
            $w = array_slice($w, 0, 100);
            $c = trim(implode(' ', $w));

            return [
                'content' => $c,
                'word_count' => count($w),
                'char_count' => mb_strlen($c),
            ];
        });
    }

    public function long(): self
    {
        return $this->state(function () {
            $p = $this->faker->paragraphs(6, true);
            $w = preg_split('/\s+/', trim($p));
            $w = array_slice($w, 0, 200);
            $c = trim(implode(' ', $w));

            return [
                'content' => $c,
                'word_count' => count($w),
                'char_count' => mb_strlen($c),
            ];
        });
    }
}
