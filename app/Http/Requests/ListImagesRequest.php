<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListImagesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'cursor' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
