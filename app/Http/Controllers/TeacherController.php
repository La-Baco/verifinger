<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Models\AuditLog;
use App\Models\Teacher;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    /**
     * Display a listing of teachers with search and pagination.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $teachers = Teacher::query()
            ->withCount('fingerprints')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nip', 'like', "%{$search}%")
                      ->orWhere('name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('teachers.index', compact('teachers', 'search'));
    }

    /**
     * Show the form for creating a new teacher.
     */
    public function create()
    {
        return view('teachers.create');
    }

    /**
     * Store a newly created teacher in storage.
     */
    public function store(StoreTeacherRequest $request)
    {
        $teacher = Teacher::create($request->validated());

        AuditLog::record(
            action: 'Tambah Data Guru',
            description: "Menambahkan data guru baru: {$teacher->name} (NIP: " . ($teacher->nip ?? 'Non-NIP') . ").",
            targetType: 'Teacher',
            targetId: $teacher->id
        );

        return redirect()->route('teachers.show', $teacher)
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    /**
     * Display the specified teacher and their fingerprints.
     */
    public function show(Teacher $teacher)
    {
        $teacher->load('fingerprints');

        return view('teachers.show', compact('teacher'));
    }

    /**
     * Show the form for editing the specified teacher.
     */
    public function edit(Teacher $teacher)
    {
        return view('teachers.edit', compact('teacher'));
    }

    /**
     * Update the specified teacher in storage.
     */
    public function update(UpdateTeacherRequest $request, Teacher $teacher)
    {
        $teacher->update($request->validated());

        AuditLog::record(
            action: 'Perbarui Data Guru',
            description: "Memperbarui data guru: {$teacher->name} (NIP: " . ($teacher->nip ?? 'Non-NIP') . ").",
            targetType: 'Teacher',
            targetId: $teacher->id
        );

        return redirect()->route('teachers.show', $teacher)
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    /**
     * Remove the specified teacher from storage.
     */
    public function destroy(Teacher $teacher)
    {
        $teacherName = $teacher->name;
        $teacherNip = $teacher->nip ?? 'Non-NIP';
        $teacherId = $teacher->id;

        $teacher->fingerprints()->delete();
        $teacher->teacherSchedules()->delete();
        $teacher->attendances()->delete();
        $teacher->delete();

        AuditLog::record(
            action: 'Hapus Data Guru',
            description: "Menghapus data guru: {$teacherName} (NIP: {$teacherNip}).",
            targetType: 'Teacher',
            targetId: $teacherId
        );

        return redirect()->route('teachers.index')
            ->with('success', 'Data guru berhasil dihapus.');
    }
}
