<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreImageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'image' => ['bail', 'required', 'mimetypes:image/jpeg,image/png', 'max:5120'],
        ];
    }
}
