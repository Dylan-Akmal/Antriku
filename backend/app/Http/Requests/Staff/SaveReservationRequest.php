<?php

namespace App\Http\Requests\Staff;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;

class SaveReservationRequest extends FormRequest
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

    public function rules(): array
    {
        return [
            'counter_id' => ['required', 'integer'],
            'reserved_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'reserved_date.after_or_equal' => 'Tanggal reservasi tidak boleh sebelum hari ini.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            'customer_phone.regex' => 'Format nomor HP tidak valid. Contoh: 081234567890.',
        ];
    }

    public function attributes(): array
    {
        return [
            'counter_id' => 'loket',
            'reserved_date' => 'tanggal reservasi',
            'start_time' => 'jam mulai',
            'end_time' => 'jam selesai',
            'customer_name' => 'nama pelanggan',
            'customer_phone' => 'nomor HP',
            'notes' => 'catatan',
        ];
    }
}