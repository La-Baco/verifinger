<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAttendanceSettingRequest;
use App\Models\AttendanceSetting;

class AttendanceSettingController extends Controller
{
    /**
     * Show the attendance settings form.
     */
    public function edit()
    {
        $setting = AttendanceSetting::getSettings();

        return view('settings.attendance', compact('setting'));
    }

    /**
     * Update the attendance settings.
     */
    public function update(UpdateAttendanceSettingRequest $request)
    {
        $setting = AttendanceSetting::getSettings();
        $setting->update($request->validated());

        \App\Models\AuditLog::record(
            action: 'Perbarui Jam Absensi',
            description: "Memperbarui jam operasional absensi: Masuk ({$setting->check_in_start} - {$setting->check_in_end}, Resmi: {$setting->official_check_in_time}), Pulang ({$setting->check_out_start} - {$setting->check_out_end}).",
            targetType: 'AttendanceSetting',
            targetId: $setting->id
        );

        return redirect()->route('settings.attendance.edit')
            ->with('success', 'Pengaturan waktu absensi berhasil disimpan.');
    }
}
