<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    use HasFactory;

    protected $fillable = [
        'passage_id',
        'wpm',
        'accuracy',
        'duration_ms',
        'keystrokes',
        'source_ip',
        'user_agent',
    ];

    protected $casts = [
        'keystrokes' => 'array',
        'wpm' => 'float',
        'accuracy' => 'float',
    ];

    public function passage(): BelongsTo
    {
        return $this->belongsTo(Passage::class, 'passage_id');
    }
}
