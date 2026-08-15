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

        return redirect()->route('settings.attendance.edit')
            ->with('success', 'Pengaturan waktu absensi berhasil disimpan.');
    }
}
