<?php

namespace Database\Seeders;

use App\Models\Passage;
use Illuminate\Database\Seeder;

class PassageSeeder extends Seeder
{
    public function run(): void
    {
        Passage::factory()->count(20)->create();
    }
}
