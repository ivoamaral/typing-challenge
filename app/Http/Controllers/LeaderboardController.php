<?php

namespace App\Http\Controllers;

use App\Models\Result;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function index(Request $request)
    {
        $limit = (int) $request->query('limit', 20);
        $limit = max(1, min($limit, 100)); // Cap the limit to prevent excessive data retrieval

        $items = Result::query()
            ->orderByDesc('wpm')
            ->orderByDesc('accuracy')
            ->orderBy('duration_ms')
            ->orderBy('created_at')
            ->limit($limit)
            ->get([
                'wpm',
                'accuracy',
                'duration_ms',
                'created_at',
            ]);

        return response()->json([
            'data' => $items,
            'count' => $items->count(),
        ]);
    }
}
