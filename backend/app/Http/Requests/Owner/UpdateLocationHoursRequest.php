<?php

namespace App\Http\Requests\Owner;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLocationHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->route('location');

        if ($location instanceof Location) {
            $location->ensureOwnedBy($this->user());
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:1,7', 'distinct'],
            'hours.*.is_closed' => ['required', 'boolean'],
            'hours.*.open_time' => ['nullable', 'required_if:hours.*.is_closed,false', 'date_format:H:i'],
            'hours.*.close_time' => [
                'nullable',
                'required_if:hours.*.is_closed,false',
                'date_format:H:i',
                'after:hours.*.open_time',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'hours.size' => 'Jam buka harus diisi untuk 7 hari.',
            'hours.*.day_of_week.distinct' => 'Setiap hari hanya boleh muncul sekali.',
            'hours.*.open_time.required_if' => 'Jam buka wajib diisi untuk hari yang tidak tutup.',
            'hours.*.close_time.required_if' => 'Jam tutup wajib diisi untuk hari yang tidak tutup.',
            'hours.*.close_time.after' => 'Jam tutup harus lebih besar dari jam buka.',
        ];
    }
}