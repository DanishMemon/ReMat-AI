<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateMatchesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('business') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'listing_id' => ['nullable', 'integer', 'exists:material_listings,id'],
            'requirement_id' => ['nullable', 'integer', 'exists:material_requirements,id'],
        ];
    }
}
