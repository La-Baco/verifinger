<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SchoolSettingController extends Controller
{
    public const CACHE_KEY = 'school_profile_settings';

    /**
     * Get the default school profile settings.
     */
    public static function getSchoolProfile(): array
    {
        return Cache::get(self::CACHE_KEY, [
            'school_name' => 'SMA Negeri 1 Prestasi',
            'npsn' => '10293847',
            'headmaster_name' => 'Drs. H. Ahmad Sudrajat, M.Pd.',
            'headmaster_nip' => '196805121994031002',
            'academic_year' => '2025/2026',
            'semester' => 'Genap',
            'phone' => '(021) 555-0199',
            'email' => 'info@sman1prestasi.sch.id',
            'address' => 'Jl. Pendidikan No. 45, Kompleks Edukasi Terpadu, Jakarta',
        ]);
    }

    /**
     * Show the form for editing school profile settings.
     */
    public function edit()
    {
        $school = self::getSchoolProfile();

        return view('settings.school', compact('school'));
    }

    /**
     * Update school profile settings.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:50'],
            'headmaster_name' => ['required', 'string', 'max:255'],
            'headmaster_nip' => ['nullable', 'string', 'max:50'],
            'academic_year' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        Cache::forever(self::CACHE_KEY, $validated);

        \App\Models\AuditLog::record(
            action: 'Perbarui Profil Sekolah',
            description: "Memperbarui profil identitas sekolah: {$validated['school_name']} (Tahun Ajaran: {$validated['academic_year']}, Semester: {$validated['semester']}).",
            targetType: 'SchoolProfile'
        );

        return redirect()->route('settings.school.edit')
            ->with('success', 'Pengaturan profil sekolah berhasil diperbarui.');
    }
}
