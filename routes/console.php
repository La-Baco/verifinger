<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('attendance:finalize-daily {--date= : The date to finalize (YYYY-MM-DD)}', function (App\Services\Attendance\AttendanceService $service) {
    $dateInput = $this->option('date');
    $date = $dateInput ? Carbon\Carbon::parse($dateInput) : Carbon\Carbon::now();

    $this->info("Memproses penutupan presensi harian untuk tanggal: {$date->toDateString()}...");
    $count = $service->finalizeDailyAbsentees($date);

    $this->info("Selesai. Total {$count} peserta wajib hadir tanpa keterangan berhasil dicatat sebagai Alfa.");
})->purpose('Finalize daily attendance and record unrecorded students and duty teachers as Alfa (Phase 19)');
