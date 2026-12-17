<?php

namespace App\Http\Requests\Owner;

use App\Models\Location;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->route('location');
        $service = $this->route('service');

        // Milik orang lain → 404 sebelum validasi berjalan.
        if ($location instanceof Location) {
            $location->ensureOwnedBy($this->user());
        }

        if ($service instanceof Service) {
            $service->ensureOwnedBy($this->user());
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'prefix' => strtoupper(trim((string) $this->input('prefix'))),
        ]);
    }

    private function locationId(): int
    {
        $location = $this->route('location');

        return $location instanceof Location
            ? $location->id
            : $this->route('service')->location_id;
    }

    public function rules(): array
    {
        $service = $this->route('service');

        return [
            'name' => ['required', 'string', 'max:80'],
            'prefix' => [
                'required',
                'regex:/^[A-Z]$/',
                // Termasuk layanan yang sudah dihapus (soft delete), karena index unik di database juga begitu.
                Rule::unique('services', 'prefix')
                    ->where('location_id', $this->locationId())
                    ->ignore($service instanceof Service ? $service->id : null),
            ],
            'daily_quota' => ['sometimes', 'integer', 'between:1,999'],
            'max_recalls' => ['sometimes', 'integer', 'between:1,10'],
            'priority_interval' => ['sometimes', 'integer', 'between:1,10'],
            'notify_before_count' => ['sometimes', 'integer', 'between:1,20'],
            'notify_before_minutes' => ['sometimes', 'integer', 'between:1,120'],
            'default_service_minutes' => ['sometimes', 'integer', 'between:1,240'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'between:0,999'],
        ];
    }

    public function messages(): array
    {
        return [
            'prefix.regex' => 'Prefix harus satu huruf A sampai Z.',
            'prefix.unique' => 'Prefix :input sudah dipakai layanan lain di tempat ini.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama layanan',
            'daily_quota' => 'kuota harian',
            'max_recalls' => 'batas panggil ulang',
            'priority_interval' => 'interval prioritas',
            'notify_before_count' => 'ambang notifikasi (nomor)',
            'notify_before_minutes' => 'ambang notifikasi (menit)',
            'default_service_minutes' => 'durasi layanan bawaan',
            'sort_order' => 'urutan',
        ];
    }
}