<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAttendanceSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'check_in_start' => ['required', 'date_format:H:i'],
            'official_check_in_time' => ['required', 'date_format:H:i', 'after:check_in_start'],
            'check_in_end' => ['required', 'date_format:H:i', 'after:official_check_in_time'],
            'check_out_start' => ['required', 'date_format:H:i', 'after:check_in_end'],
            'check_out_end' => ['required', 'date_format:H:i', 'after:check_out_start'],
            'late_tolerance' => ['required', 'integer', 'min:0', 'max:120'],
            'cooldown_seconds' => ['required', 'integer', 'min:5', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'check_in_start.required' => 'Waktu mulai absensi masuk wajib diisi.',
            'official_check_in_time.required' => 'Jam masuk resmi sekolah wajib diisi.',
            'official_check_in_time.after' => 'Jam masuk resmi harus setelah waktu mulai mesin absensi masuk.',
            'check_in_end.required' => 'Batas akhir absensi masuk wajib diisi.',
            'check_in_end.after' => 'Batas akhir absensi masuk harus setelah jam masuk resmi.',
            'check_out_start.required' => 'Waktu mulai absensi pulang wajib diisi.',
            'check_out_start.after' => 'Waktu mulai absensi pulang harus setelah batas akhir absensi masuk.',
            'check_out_end.required' => 'Batas akhir absensi pulang wajib diisi.',
            'check_out_end.after' => 'Batas akhir absensi pulang harus setelah waktu mulai absensi pulang.',
            'late_tolerance.required' => 'Toleransi keterlambatan wajib diisi.',
            'cooldown_seconds.required' => 'Waktu jeda anti duplicate scan wajib diisi.',
        ];
    }
}
