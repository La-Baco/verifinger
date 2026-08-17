<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHolidayRequest;
use App\Http\Requests\UpdateHolidayRequest;
use App\Models\Holiday;
use Illuminate\Http\Request;

class HolidayController extends Controller
{
    /**
     * Display a listing of holidays.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $year = $request->input('year', date('Y'));

        $query = Holiday::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($year) {
            $query->where(function ($q) use ($year) {
                $q->whereYear('date', $year)
                  ->orWhere(function ($q2) use ($year) {
                      $q2->whereNotNull('end_date')->whereYear('end_date', $year);
                  });
            });
        }

        $holidays = $query->orderBy('date', 'desc')->paginate(15)->withQueryString();

        return view('settings.holidays.index', compact('holidays', 'search', 'year'));
    }

    /**
     * Show the form for creating a new holiday.
     */
    public function create()
    {
        return view('settings.holidays.create');
    }

    /**
     * Store a newly created holiday in storage.
     */
    public function store(StoreHolidayRequest $request)
    {
        $holiday = Holiday::create($request->validated());

        \App\Models\AuditLog::record(
            action: 'Tambah Hari Libur',
            description: "Menambahkan hari libur: {$holiday->name} ({$holiday->date_range_formatted}).",
            targetType: 'Holiday',
            targetId: $holiday->id
        );

        return redirect()->route('settings.holidays.index')
            ->with('success', 'Hari libur berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified holiday.
     */
    public function edit(Holiday $holiday)
    {
        return view('settings.holidays.edit', compact('holiday'));
    }

    /**
     * Update the specified holiday in storage.
     */
    public function update(UpdateHolidayRequest $request, Holiday $holiday)
    {
        $holiday->update($request->validated());

        \App\Models\AuditLog::record(
            action: 'Perbarui Hari Libur',
            description: "Memperbarui data hari libur: {$holiday->name} ({$holiday->date_range_formatted}).",
            targetType: 'Holiday',
            targetId: $holiday->id
        );

        return redirect()->route('settings.holidays.index')
            ->with('success', 'Hari libur berhasil diperbarui.');
    }

    /**
     * Toggle active status.
     */
    public function toggle(Holiday $holiday)
    {
        $holiday->update(['is_active' => !$holiday->is_active]);

        $statusStr = $holiday->is_active ? 'diaktifkan' : 'dinonaktifkan';

        \App\Models\AuditLog::record(
            action: 'Ubah Status Hari Libur',
            description: "Mengubah status hari libur {$holiday->name} menjadi {$statusStr}.",
            targetType: 'Holiday',
            targetId: $holiday->id
        );

        return redirect()->route('settings.holidays.index')
            ->with('success', "Hari libur '{$holiday->name}' berhasil {$statusStr}.");
    }

    /**
     * Remove the specified holiday from storage.
     */
    public function destroy(Holiday $holiday)
    {
        $holidayName = $holiday->name;
        $holidayId = $holiday->id;

        $holiday->delete();

        \App\Models\AuditLog::record(
            action: 'Hapus Hari Libur',
            description: "Menghapus hari libur: {$holidayName}.",
            targetType: 'Holiday',
            targetId: $holidayId
        );

        return redirect()->route('settings.holidays.index')
            ->with('success', 'Hari libur berhasil dihapus.');
    }
}
