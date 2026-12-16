<?php

namespace App\Http\Requests\Owner;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->route('location');

        // Dicek sebelum validasi agar tempat milik orang lain menghasilkan 404, bukan 422.
        if ($location instanceof Location) {
            $location->ensureOwnedBy($this->user());
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'unit_label' => trim((string) $this->input('unit_label')) ?: 'Loket',
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(Location::CATEGORIES)],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:60'],
            'unit_label' => ['required', 'string', 'max:20'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama tempat',
            'category' => 'kategori',
            'address' => 'alamat',
            'city' => 'kota',
            'unit_label' => 'label unit',
        ];
    }
}