<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use Illuminate\Database\Seeder;

class BaiturRahmanSchoolSeeder extends Seeder
{
    /**
     * Seed school data for SMA ISLAM BAITUR RAHMAN (Tahun Pelajaran 2026/2027).
     *
     * Data meliputi:
     * 1. 3 Data Kelas (XII IPS, XI IPS, X IPS)
     * 2. 30 Data Siswa terhubung ke masing-masing kelas
     * 3. 12 Data Guru
     * 4. 17 Jadwal Mengajar Guru (Senin - Sabtu)
     * 5. 6 Jadwal Guru Piket (Senin - Sabtu)
     */
    public function run(): void
    {
        $academicYear = '2026/2027';

        // =========================================================================
        // 1. DATA KELAS
        // =========================================================================
        $classesData = [
            'XII IPS' => ['grade' => 'XII', 'academic_year' => $academicYear, 'status' => 'active'],
            'XI IPS'  => ['grade' => 'XI',  'academic_year' => $academicYear, 'status' => 'active'],
            'X IPS'   => ['grade' => 'X',   'academic_year' => $academicYear, 'status' => 'active'],
        ];

        $classes = [];
        foreach ($classesData as $name => $attributes) {
            $classes[$name] = SchoolClass::updateOrCreate(
                ['name' => $name],
                $attributes
            );
        }

        // =========================================================================
        // 2. DATA SISWA
        // =========================================================================
        $studentsData = [
            // KELAS XII IPS (6 Siswa)
            'XII IPS' => [
                ['nis' => '1201', 'name' => 'Sri Wahyuni', 'gender' => 'P'],
                ['nis' => '1202', 'name' => 'Riskiyana Ramadhani', 'gender' => 'P'],
                ['nis' => '1203', 'name' => 'Afita Nur Laili', 'gender' => 'P'],
                ['nis' => '1204', 'name' => 'Ramli', 'gender' => 'L'],
                ['nis' => '1205', 'name' => 'Romi Purwanto', 'gender' => 'L'],
                ['nis' => '1206', 'name' => 'Dicky Firmansyah', 'gender' => 'L'],
            ],
            // KELAS XI IPS (14 Siswa)
            'XI IPS' => [
                ['nis' => '1101', 'name' => 'Ahmad Febriansyah', 'gender' => 'L'],
                ['nis' => '1102', 'name' => 'Ali Rifha', 'gender' => 'L'],
                ['nis' => '1103', 'name' => 'Baitur rahman', 'gender' => 'L'],
                ['nis' => '1104', 'name' => 'M. Ramadan', 'gender' => 'L'],
                ['nis' => '1105', 'name' => 'Moh. David Maulana', 'gender' => 'L'],
                ['nis' => '1106', 'name' => 'Moh. Reza', 'gender' => 'L'],
                ['nis' => '1107', 'name' => 'Mohammad Riki', 'gender' => 'L'],
                ['nis' => '1108', 'name' => 'Nia Safitri', 'gender' => 'P'],
                ['nis' => '1109', 'name' => 'Rahmatilla', 'gender' => 'P'],
                ['nis' => '1110', 'name' => 'Susiana', 'gender' => 'P'],
                ['nis' => '1111', 'name' => 'Soni Maulana Iqbul', 'gender' => 'L'],
                ['nis' => '1112', 'name' => 'Syamsul Arifin', 'gender' => 'L'],
                ['nis' => '1113', 'name' => 'Wahdartul Wardah A.', 'gender' => 'P'],
                ['nis' => '1114', 'name' => 'Yasmin Norasiyah', 'gender' => 'P'],
            ],
            // KELAS X IPS (10 Siswa)
            'X IPS' => [
                ['nis' => '1001', 'name' => 'Dewi Atika', 'gender' => 'P'],
                ['nis' => '1002', 'name' => 'Warninda', 'gender' => 'P'],
                ['nis' => '1003', 'name' => 'Suriyanto', 'gender' => 'L'],
                ['nis' => '1004', 'name' => 'Qomarus Zaman', 'gender' => 'L'],
                ['nis' => '1005', 'name' => 'Haqiqi rahman', 'gender' => 'L'],
                ['nis' => '1006', 'name' => 'Mas aril', 'gender' => 'L'],
                ['nis' => '1007', 'name' => 'Ahmad Ramadan', 'gender' => 'L'],
                ['nis' => '1008', 'name' => 'Ahmad kevin', 'gender' => 'L'],
                ['nis' => '1009', 'name' => 'Maulana aditia', 'gender' => 'L'],
                ['nis' => '1010', 'name' => 'Usman muhfa', 'gender' => 'L'],
            ],
        ];

        foreach ($studentsData as $className => $studentList) {
            $classId = $classes[$className]->id;
            foreach ($studentList as $student) {
                Student::updateOrCreate(
                    ['nis' => $student['nis']],
                    [
                        'class_id' => $classId,
                        'name' => $student['name'],
                        'gender' => $student['gender'],
                        'status' => 'active',
                    ]
                );
            }
        }

        // =========================================================================
        // 3. DATA GURU (12 Guru)
        // =========================================================================
        $teachersData = [
            ['name' => 'Dilla Fadila, M.Pd', 'gender' => 'P'],
            ['name' => 'Faisal Akbar, S.Pd', 'gender' => 'L'],
            ['name' => 'Ridayana, S.E', 'gender' => 'P'],
            ['name' => 'Sugiyanto, M.Pd', 'gender' => 'L'],
            ['name' => 'Madani, S.Pd', 'gender' => 'L'],
            ['name' => 'Rafika, S.Pd', 'gender' => 'P'],
            ['name' => "Rusydi Asy'ari, S.s", 'gender' => 'L'],
            ['name' => 'Apriildya Safitri, S.E', 'gender' => 'P'],
            ['name' => 'Dina Sofiyatil Akmalah, S.FU', 'gender' => 'P'],
            ['name' => 'Subhan Aziz., S.S', 'gender' => 'L'],
            ['name' => 'Syaifurrahman, S.Pd', 'gender' => 'L'],
            ['name' => 'Khairul Anam, S.Kom', 'gender' => 'L'],
        ];

        $teachers = [];
        foreach ($teachersData as $teacher) {
            $createdTeacher = Teacher::updateOrCreate(
                ['name' => $teacher['name']],
                [
                    'gender' => $teacher['gender'],
                    'status' => 'active',
                ]
            );
            $teachers[$teacher['name']] = $createdTeacher;
        }

        // =========================================================================
        // 4. JADWAL GURU MENGAJAR (17 Jadwal: 1=Senin .. 6=Sabtu)
        // =========================================================================
        $teachingSchedules = [
            // SENIN (Day 1)
            1 => [
                'Dilla Fadila, M.Pd',
                'Faisal Akbar, S.Pd',
                'Ridayana, S.E',
            ],
            // SELASA (Day 2)
            2 => [
                'Dilla Fadila, M.Pd',
                'Madani, S.Pd',
                'Sugiyanto, M.Pd',
            ],
            // RABU (Day 3)
            3 => [
                'Rafika, S.Pd',
                "Rusydi Asy'ari, S.s",
                'Apriildya Safitri, S.E',
            ],
            // KAMIS (Day 4)
            4 => [
                'Madani, S.Pd',
                'Subhan Aziz., S.S',
                'Dina Sofiyatil Akmalah, S.FU',
            ],
            // JUMAT (Day 5)
            5 => [
                'Syaifurrahman, S.Pd',
                'Dina Sofiyatil Akmalah, S.FU',
            ],
            // SABTU (Day 6)
            6 => [
                'Subhan Aziz., S.S',
                'Khairul Anam, S.Kom',
                'Dilla Fadila, M.Pd',
            ],
        ];

        foreach ($teachingSchedules as $dayOfWeek => $teacherNames) {
            foreach ($teacherNames as $name) {
                if (isset($teachers[$name])) {
                    TeacherSchedule::updateOrCreate(
                        [
                            'teacher_id' => $teachers[$name]->id,
                            'day_of_week' => $dayOfWeek,
                        ],
                        [
                            'type' => TeacherSchedule::TYPE_TEACHING,
                            'status' => 'active',
                        ]
                    );
                }
            }
        }

        // =========================================================================
        // 5. DATA GURU PIKET (6 Jadwal: 1=Senin .. 6=Sabtu)
        // =========================================================================
        $dutySchedules = [
            1 => 'Sugiyanto, M.Pd',
            2 => 'Faisal Akbar, S.Pd',
            3 => 'Dina Sofiyatil Akmalah, S.FU',
            4 => 'Faisal Akbar, S.Pd',
            5 => 'Ridayana, S.E',
            6 => 'Apriildya Safitri, S.E',
        ];

        foreach ($dutySchedules as $dayOfWeek => $name) {
            if (isset($teachers[$name])) {
                TeacherSchedule::updateOrCreate(
                    [
                        'teacher_id' => $teachers[$name]->id,
                        'day_of_week' => $dayOfWeek,
                    ],
                    [
                        'type' => TeacherSchedule::TYPE_DUTY,
                        'status' => 'active',
                    ]
                );
            }
        }
    }
}
