<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\AuditLog;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    /**
     * Display a listing of students with search, class filter, and pagination.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $classId = $request->input('class_id');

        $students = Student::query()
            ->with('schoolClass')
            ->withCount('fingerprints')
            ->when($classId, function ($query, $classId) {
                $query->where('class_id', $classId);
            })
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nis', 'like', "%{$search}%")
                      ->orWhere('name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $classes = SchoolClass::where('status', 'active')
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        return view('students.index', compact('students', 'classes', 'search', 'classId'));
    }

    /**
     * Show the form for creating a new student.
     */
    public function create()
    {
        $classes = SchoolClass::where('status', 'active')
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        return view('students.create', compact('classes'));
    }

    /**
     * Store a newly created student in storage.
     */
    public function store(StoreStudentRequest $request)
    {
        $student = Student::create($request->validated());

        AuditLog::record(
            action: 'Tambah Data Siswa',
            description: "Menambahkan data siswa baru: {$student->name} (NIS: {$student->nis}).",
            targetType: 'Student',
            targetId: $student->id
        );

        return redirect()->route('students.show', $student)
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    /**
     * Display the specified student and their fingerprints.
     */
    public function show(Student $student)
    {
        $student->load(['schoolClass', 'fingerprints']);

        return view('students.show', compact('student'));
    }

    /**
     * Show the form for editing the specified student.
     */
    public function edit(Student $student)
    {
        $classes = SchoolClass::where('status', 'active')
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        return view('students.edit', compact('student', 'classes'));
    }

    /**
     * Update the specified student in storage.
     */
    public function update(UpdateStudentRequest $request, Student $student)
    {
        $student->update($request->validated());

        AuditLog::record(
            action: 'Perbarui Data Siswa',
            description: "Memperbarui data siswa: {$student->name} (NIS: {$student->nis}).",
            targetType: 'Student',
            targetId: $student->id
        );

        return redirect()->route('students.show', $student)
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    /**
     * Remove the specified student from storage.
     */
    public function destroy(Student $student)
    {
        $studentName = $student->name;
        $studentNis = $student->nis;
        $studentId = $student->id;

        // Polymorphic fingerprints cascade deletion
        $student->fingerprints()->delete();
        $student->delete();

        AuditLog::record(
            action: 'Hapus Data Siswa',
            description: "Menghapus data siswa: {$studentName} (NIS: {$studentNis}).",
            targetType: 'Student',
            targetId: $studentId
        );

        return redirect()->route('students.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }
}
