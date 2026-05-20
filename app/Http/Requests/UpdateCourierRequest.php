<?php

namespace App\Http\Requests;

use App\Models\Courier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $courierId = $this->route('courier')?->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => [
                'sometimes', 'required', 'email:rfc', 'max:191',
                Rule::unique('couriers', 'email')->ignore($courierId),
            ],
            'phone' => ['sometimes', 'required', 'string', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'nik' => [
                'sometimes', 'nullable', 'string', 'max:32',
                Rule::unique('couriers', 'nik')->ignore($courierId),
            ],
            'level' => ['sometimes', 'required', 'integer', 'between:'.Courier::MIN_LEVEL.','.Courier::MAX_LEVEL],
            'vehicle_type' => ['sometimes', 'nullable', 'string', Rule::in(['motorcycle', 'car', 'bicycle', 'van'])],
            'vehicle_plate' => ['sometimes', 'nullable', 'string', 'max:16'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
