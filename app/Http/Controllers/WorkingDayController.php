<?php

namespace App\Http\Controllers;

use App\Models\WorkingDay;
use Illuminate\Http\Request;

class WorkingDayController extends Controller
{
    /**
     * Show the working days configuration form.
     */
    public function edit()
    {
        WorkingDay::seedDefaults();

        $workingDays = WorkingDay::orderBy('day_of_week')->get();

        return view('settings.working_days', compact('workingDays'));
    }

    /**
     * Update working days configuration.
     */
    public function update(Request $request)
    {
        $activeDays = $request->input('active_days', []);

        $workingDays = WorkingDay::all();

        foreach ($workingDays as $day) {
            $day->update([
                'is_active' => in_array($day->day_of_week, $activeDays),
            ]);
        }

        \App\Models\AuditLog::record(
            action: 'Perbarui Hari Kerja',
            description: "Memperbarui konfigurasi hari kerja sekolah (Hari aktif: " . implode(', ', $activeDays) . ").",
            targetType: 'WorkingDay'
        );

        return redirect()->route('settings.working-days.edit')
            ->with('success', 'Pengaturan hari kerja sekolah berhasil disimpan.');
    }
}
