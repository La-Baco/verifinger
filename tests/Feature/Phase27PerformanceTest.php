<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use App\Models\User;
use App\Models\WorkingDay;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase27PerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        AttendanceSetting::getSettings();
        WorkingDay::seedDefaults();

        $this->admin = User::factory()->create([
            'name' => 'Admin Performa',
            'email' => 'admin@performance.sch.id',
            'role' => 'admin',
        ]);

        $this->class = SchoolClass::create([
            'name' => 'XII MIPA 1',
            'grade' => 'XII',
            'academic_year' => '2025/2026',
            'status' => 'active',
        ]);
    }

    /**
     * TEST 1: AttendanceSetting uses caching and invalidates on update.
     */
    public function test_attendance_setting_caches_and_invalidates_properly(): void
    {
        Cache::flush();

        // 1. First call caches setting
        $setting1 = AttendanceSetting::getSettings();
        $this->assertTrue(Cache::has('attendance_settings_singleton'));

        // 2. Modify setting -> cache is automatically forgotten
        $setting1->update(['late_tolerance' => 25]);
        $this->assertFalse(Cache::has('attendance_settings_singleton'));

        // 3. Subsequent call refreshes cache
        $setting2 = AttendanceSetting::getSettings();
        $this->assertEquals(25, $setting2->late_tolerance);
        $this->assertTrue(Cache::has('attendance_settings_singleton'));
    }

    /**
     * TEST 2: WorkingDay uses caching and invalidates on update.
     */
    public function test_working_days_cache_and_invalidation(): void
    {
        Cache::flush();

        $workingDays = WorkingDay::getAllCached();
        $this->assertCount(7, $workingDays);
        $this->assertTrue(Cache::has('working_days_all_cached'));

        $monday = WorkingDay::where('day_of_week', 1)->first();
        $monday->update(['is_active' => false]);

        $this->assertFalse(Cache::has('working_days_all_cached'));
    }

    /**
     * TEST 3: Teacher monthly recap executes with eager loaded schedules without N+1 query explosion.
     */
    public function test_teacher_monthly_recap_performance_with_eager_loading(): void
    {
        // Create 10 teachers with schedules
        for ($i = 1; $i <= 10; $i++) {
            $teacher = Teacher::create([
                'nip' => "19800101200000100{$i}",
                'name' => "Guru {$i}",
                'gender' => 'L',
                'status' => 'active',
            ]);

            TeacherSchedule::create([
                'teacher_id' => $teacher->id,
                'day_of_week' => 1,
                'type' => TeacherSchedule::TYPE_TEACHING,
                'status' => 'active',
            ]);
        }

        $service = app(AttendanceService::class);

        // Count queries executed during monthly recap
        DB::flushQueryLog();
        DB::enableQueryLog();

        $recap = $service->getTeacherMonthlyRecap(8, 2026);

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertCount(10, $recap['teacher_rows']);
        // Query count should be very low (typically 3-4 queries: teachers with schedules, holidays, attendances)
        $this->assertLessThan(10, $queryCount, "Teacher recap should execute with minimal queries (actual: {$queryCount})");
    }

    /**
     * TEST 4: AttendanceController index executes optimized stats grouped query.
     */
    public function test_attendance_index_stats_aggregation(): void
    {
        $today = Carbon::today()->toDateString();

        $student = Student::create([
            'nis' => '8888',
            'name' => 'Budi Santoso',
            'class_id' => $this->class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => $today,
            'status' => 'present',
            'check_in' => '06:45:00',
        ]);

        $response = $this->actingAs($this->admin)->get(route('attendance.index', ['date' => $today]));
        $response->assertStatus(200);
        $response->assertViewHas('totalToday', 1);
        $response->assertViewHas('presentCount', 1);
        $response->assertViewHas('lateCount', 0);
    }

    /**
     * TEST 5: Dashboard loads with master counts and cached device status.
     */
    public function test_dashboard_performance_loading(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertViewHas('totalClasses', 1);
        $this->assertTrue(Cache::has('count_active_classes'));
    }
}
