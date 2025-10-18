<?php

namespace App\Http\Controllers;

use App\Models\Passage;

class PassageController extends Controller
{
    public function random()
    {
        $passage = Passage::inRandomOrder()->firstOrFail();

        return response()->json($passage);
    }
}
