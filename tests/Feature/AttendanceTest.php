<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected AttendanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->service = app(AttendanceService::class);

        // Ensure default settings
        AttendanceSetting::getSettings()->update([
            'check_in_start' => '05:00',
            'official_check_in_time' => '07:00',
            'check_in_end' => '09:00',
            'check_out_start' => '13:00',
            'check_out_end' => '18:00',
            'late_tolerance' => 15,
            'cooldown_seconds' => 30,
        ]);
    }

    public function test_admin_can_view_and_update_attendance_settings(): void
    {
        $response = $this->actingAs($this->user)->get(route('settings.attendance.edit'));
        $response->assertStatus(200);
        $response->assertSee('Pengaturan Waktu Absensi');

        $updateResponse = $this->actingAs($this->user)->put(route('settings.attendance.update'), [
            'check_in_start' => '05:30',
            'official_check_in_time' => '07:15',
            'check_in_end' => '08:45',
            'check_out_start' => '14:00',
            'check_out_end' => '17:30',
            'late_tolerance' => 20,
            'cooldown_seconds' => 45,
        ]);

        $updateResponse->assertRedirect(route('settings.attendance.edit'));
        $this->assertDatabaseHas('attendance_settings', [
            'official_check_in_time' => '07:15',
            'late_tolerance' => 20,
        ]);
    }

    public function test_normal_check_in_is_recorded_as_present(): void
    {
        $student = Student::create([
            'nis' => '1001',
            'name' => 'Ahmad',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Scan at 06:45 (Before 07:00 official time)
        $scanTime = Carbon::createFromTime(6, 45, 0);
        $result = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            score: 85,
            customTime: $scanTime
        );

        $this->assertTrue($result->success);
        $this->assertEquals('checked_in', $result->action);
        $this->assertEquals('present', $result->status);
        $this->assertEquals('early', $result->checkInStatus);

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'status' => 'present',
        ]);
    }

    public function test_check_in_within_tolerance_is_recorded_as_present(): void
    {
        $student = Student::create([
            'nis' => '1002',
            'name' => 'Budi',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Scan at 07:10 (Official 07:00 + tolerance 15 mins = deadline 07:15)
        $scanTime = Carbon::createFromTime(7, 10, 0);
        $result = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: $scanTime
        );

        $this->assertTrue($result->success);
        $this->assertEquals('checked_in', $result->action);
        $this->assertEquals('present', $result->status);
        $this->assertEquals('on_time', $result->checkInStatus);
    }

    public function test_check_in_after_tolerance_is_recorded_as_late(): void
    {
        $teacher = Teacher::create([
            'nip' => '19800101',
            'name' => 'Pak Guru',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Scan at 07:25 (After 07:15 late threshold)
        $scanTime = Carbon::createFromTime(7, 25, 0);

        \App\Models\TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => $scanTime->dayOfWeekIso,
            'type' => \App\Models\TeacherSchedule::TYPE_DUTY,
            'status' => 'active',
        ]);

        $result = $this->service->processFingerprintAttendance(
            Teacher::class,
            $teacher->id,
            customTime: $scanTime
        );

        $this->assertTrue($result->success);
        $this->assertEquals('checked_in', $result->action);
        $this->assertEquals('late', $result->status);
        $this->assertEquals('late', $result->checkInStatus);

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Teacher::class,
            'attendable_id' => $teacher->id,
            'status' => 'late',
        ]);
    }

    public function test_repeated_check_in_returns_already_checked_in(): void
    {
        $student = Student::create([
            'nis' => '1003',
            'name' => 'Citra',
            'gender' => 'P',
            'status' => 'active',
        ]);

        $time1 = Carbon::createFromTime(6, 50, 0);
        $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $time1);

        // Clear cooldown to test business logic branch
        Cache::flush();

        $time2 = Carbon::createFromTime(7, 30, 0);
        $result = $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $time2);

        $this->assertFalse($result->success);
        $this->assertEquals('already_checked_in', $result->action);
    }

    public function test_check_out_during_checkout_window(): void
    {
        $student = Student::create([
            'nis' => '1004',
            'name' => 'Dewi',
            'gender' => 'P',
            'status' => 'active',
        ]);

        // Morning check-in
        $morning = Carbon::createFromTime(6, 45, 0);
        $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $morning);

        Cache::flush();

        // Afternoon check-out at 15:30 (Window: 13:00 - 18:00)
        $afternoon = Carbon::createFromTime(15, 30, 0);
        $result = $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $afternoon);

        $this->assertTrue($result->success);
        $this->assertEquals('checked_out', $result->action);

        $attendance = Attendance::where('attendable_id', $student->id)->first();
        $this->assertNotNull($attendance->check_out);
    }

    public function test_scan_after_checkout_returns_already_completed(): void
    {
        $student = Student::create([
            'nis' => '1005',
            'name' => 'Eko',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $morning = Carbon::createFromTime(6, 45, 0);
        $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $morning);
        Cache::flush();

        $afternoon = Carbon::createFromTime(15, 0, 0);
        $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $afternoon);
        Cache::flush();

        // 3rd scan in evening
        $evening = Carbon::createFromTime(16, 0, 0);
        $result = $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $evening);

        $this->assertFalse($result->success);
        $this->assertEquals('already_completed', $result->action);
    }

    public function test_scan_outside_window_is_rejected(): void
    {
        $student = Student::create([
            'nis' => '1006',
            'name' => 'Fajar',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Scan at 11:30 (Outside 05:00-09:00 and 13:00-18:00)
        $midday = Carbon::createFromTime(11, 30, 0);
        $result = $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $midday);

        $this->assertFalse($result->success);
        $this->assertEquals('outside_attendance_window', $result->action);
        $this->assertDatabaseMissing('attendances', [
            'attendable_id' => $student->id,
        ]);
    }

    public function test_inactive_person_cannot_attend(): void
    {
        $student = Student::create([
            'nis' => '1007',
            'name' => 'Gita',
            'gender' => 'P',
            'status' => 'inactive',
        ]);

        $morning = Carbon::createFromTime(6, 45, 0);
        $result = $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $morning);

        $this->assertFalse($result->success);
        $this->assertEquals('not_active', $result->action);
    }

    public function test_anti_duplicate_cooldown(): void
    {
        $student = Student::create([
            'nis' => '1008',
            'name' => 'Hadi',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $time1 = Carbon::createFromTime(6, 45, 0);
        $result1 = $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $time1);
        $this->assertTrue($result1->success);

        // Immediate second scan within cooldown
        $time2 = Carbon::createFromTime(6, 45, 2);
        $result2 = $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $time2);
        $this->assertFalse($result2->success);
        $this->assertEquals('cooldown_ignored', $result2->action);
    }

    public function test_can_view_attendance_machine_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('fingerprint.attendance'));
        $response->assertStatus(200);
        $response->assertSee('Mesin Presensi Sidik Jari');
    }

    public function test_can_view_attendance_history_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('attendance.index'));
        $response->assertStatus(200);
        $response->assertSee('Riwayat Presensi Harian');
    }
}
