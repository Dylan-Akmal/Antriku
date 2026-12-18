<?php

namespace App\Http\Requests\Queue;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TakeTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'guest_id' => $this->header('X-Guest-Id'),
            'guest_name' => $this->filled('guest_name') ? trim((string) $this->input('guest_name')) : null,
        ]);
    }

    public function rules(): array
    {
        $isGuest = $this->user('sanctum') === null;

        return [
            'service_id' => ['required', 'integer'],
            'source' => ['nullable', Rule::in(['app', 'web'])],
            'guest_id' => [$isGuest ? 'required' : 'nullable', 'uuid'],
            'guest_name' => [$isGuest ? 'required' : 'nullable', 'string', 'max:100'],
            'guest_phone' => ['nullable', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'guest_id.required' => 'Identitas perangkat tamu (X-Guest-Id) wajib dikirim.',
            'guest_id.uuid' => 'Identitas perangkat tamu tidak valid.',
            'guest_phone.regex' => 'Format nomor HP tidak valid. Contoh: 081234567890.',
        ];
    }

    public function attributes(): array
    {
        return [
            'service_id' => 'layanan',
            'guest_name' => 'nama',
            'guest_phone' => 'nomor HP',
        ];
    }
}