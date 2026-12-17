<?php

namespace App\Http\Requests\Owner;

use App\Models\Counter;
use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCounterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->route('location');
        $counter = $this->route('counter');

        if ($location instanceof Location) {
            $location->ensureOwnedBy($this->user());
        }

        if ($counter instanceof Counter) {
            $counter->ensureOwnedBy($this->user());
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
        ]);
    }

    private function locationId(): int
    {
        $location = $this->route('location');

        return $location instanceof Location
            ? $location->id
            : $this->route('counter')->location_id;
    }

    public function rules(): array
    {
        $counter = $this->route('counter');

        return [
            'name' => [
                'required',
                'string',
                'max:40',
                Rule::unique('counters', 'name')
                    ->where('location_id', $this->locationId())
                    ->ignore($counter instanceof Counter ? $counter->id : null),
            ],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => [
                'integer',
                'distinct',
                // Hanya layanan di tempat yang sama dan belum dihapus.
                Rule::exists('services', 'id')
                    ->where('location_id', $this->locationId())
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Nama :input sudah dipakai di tempat ini.',
            'service_ids.required' => 'Pilih minimal satu layanan.',
            'service_ids.min' => 'Pilih minimal satu layanan.',
            'service_ids.*.exists' => 'Layanan yang dipilih tidak ditemukan di tempat ini.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama loket',
            'service_ids' => 'layanan',
        ];
    }
}