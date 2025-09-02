<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'name' => 'sometimes|string|max:100',
            'bio' => 'sometimes|nullable|string',
            'portfolio_url' => 'sometimes|nullable|url',
            'preferences' => 'sometimes|nullable|array',
        ];
    }
}
