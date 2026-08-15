<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'grade' => ['required', 'string', 'max:10'],
            'academic_year' => ['required', 'string', 'max:20'],
            'status' => ['required', 'in:active,inactive'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama kelas wajib diisi (Contoh: RPL 1).',
            'grade.required' => 'Tingkat kelas wajib dipilih (Contoh: X).',
            'academic_year.required' => 'Tahun ajaran wajib diisi (Contoh: 2026/2027).',
            'status.required' => 'Status kelas wajib dipilih.',
        ];
    }
}
