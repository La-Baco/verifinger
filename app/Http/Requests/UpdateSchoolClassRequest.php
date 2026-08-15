<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolClassRequest extends FormRequest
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
            'name.required' => 'Nama kelas wajib diisi.',
            'grade.required' => 'Tingkat kelas wajib dipilih.',
            'academic_year.required' => 'Tahun ajaran wajib diisi.',
            'status.required' => 'Status kelas wajib dipilih.',
        ];
    }
}
