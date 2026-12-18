<?php

namespace App\Http\Requests\Owner;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class AddStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->route('location');

        if ($location instanceof Location) {
            $location->ensureOwnedBy($this->user());
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
            'name' => trim((string) $this->input('name')),
        ]);
    }

    public function rules(): array
    {
        $isNewAccount = ! User::where('email', $this->input('email'))->exists();

        // Data akun hanya wajib bila email belum terdaftar.
        $requiredForNew = $isNewAccount ? 'required' : 'nullable';

        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'name' => [$requiredForNew, 'string', 'max:100'],
            'phone' => [$requiredForNew, 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'password' => [$requiredForNew, 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Format nomor HP tidak valid. Contoh: 081234567890.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'phone' => 'nomor HP',
            'password' => 'kata sandi awal',
        ];
    }
}