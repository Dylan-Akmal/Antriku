<?php

namespace App\Http\Requests\Staff;

use App\Models\Location;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WalkInTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->route('location');

        if ($location instanceof Location) {
            $assigned = $this->user()->assignedLocations()->whereKey($location->id)->exists();
            abort_unless($assigned, 404);
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'guest_name' => trim((string) $this->input('guest_name')),
        ]);
    }

    public function rules(): array
    {
        return [
            'service_id' => ['required', 'integer'],
            'guest_name' => ['required', 'string', 'max:100'],
            'guest_phone' => ['nullable', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'is_priority' => ['nullable', 'boolean'],
            'priority_reason' => [
                Rule::requiredIf(fn () => $this->boolean('is_priority')),
                'nullable',
                Rule::in(Ticket::PRIORITY_REASONS),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'guest_phone.regex' => 'Format nomor HP tidak valid. Contoh: 081234567890.',
            'priority_reason.required' => 'Alasan prioritas wajib dipilih.',
        ];
    }

    public function attributes(): array
    {
        return [
            'service_id' => 'layanan',
            'guest_name' => 'nama',
            'guest_phone' => 'nomor HP',
            'priority_reason' => 'alasan prioritas',
        ];
    }
}