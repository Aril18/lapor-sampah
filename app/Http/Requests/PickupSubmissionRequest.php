<?php

namespace App\Http\Requests;

use App\Models\PickupRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PickupSubmissionRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('create', PickupRequest::class) ?? false; }

    public function rules(): array
    {
        return [
            'waste_type' => ['required', Rule::in(PickupRequest::TYPES)],
            'quantity' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
