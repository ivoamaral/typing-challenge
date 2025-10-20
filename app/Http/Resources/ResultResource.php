<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource for formatting typing test result responses.
 */
class ResultResource extends JsonResource
{
    private array $rankingData;

    /**
     * Create a new resource instance with ranking data.
     */
    public function __construct($resource, array $rankingData = [])
    {
        parent::__construct($resource);
        $this->rankingData = $rankingData;
    }

    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'wpm' => (float) $this->wpm,
            'accuracy' => (float) $this->accuracy,
            'duration_ms' => $this->duration_ms,
            'rank' => $this->rankingData['rank'] ?? null,
            'percentile' => $this->rankingData['percentile'] ?? null,
            'created_at' => $this->created_at,
        ];
    }
}
