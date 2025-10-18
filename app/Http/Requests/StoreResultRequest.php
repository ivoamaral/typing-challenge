<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreResultRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'passage_id' => ['required', 'exists:passage,id'],
            'wpm' => ['required', 'numeric', 'min:0', 'max:220'],
            'accuracy' => ['required', 'numeric', 'min:0', 'max:100'],
            'duration_ms' => ['required', 'integer', 'min:1000', 'max:900000'],
            'keystrokes' => ['nullable', 'array', 'max:5000'],
        ];
    }
}
