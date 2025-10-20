<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Passage extends Model
{
    use HasFactory;

    protected $table = 'passage';

    protected $fillable = [
        'title',
        'content',
        'word_count',
        'char_count',
    ];

    public function results(): HasMany
    {
        return $this->hasMany(Result::class, 'passage_id');
    }
}
