<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSchoolClassRequest;
use App\Http\Requests\UpdateSchoolClassRequest;
use App\Models\AuditLog;
use App\Models\SchoolClass;
use Illuminate\Http\Request;

class SchoolClassController extends Controller
{
    /**
     * Display a listing of classes.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $grade = $request->input('grade');
        $status = $request->input('status');

        $query = SchoolClass::withCount('students');

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($grade) {
            $query->where('grade', $grade);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $classes = $query->orderBy('grade')->orderBy('name')->paginate(10)->withQueryString();

        return view('classes.index', compact('classes', 'search', 'grade', 'status'));
    }

    /**
     * Show the form for creating a new class.
     */
    public function create()
    {
        return view('classes.create');
    }

    /**
     * Store a newly created class.
     */
    public function store(StoreSchoolClassRequest $request)
    {
        $class = SchoolClass::create($request->validated());

        AuditLog::record(
            action: 'Tambah Data Kelas',
            description: "Menambahkan rombel kelas baru: {$class->name} (Tingkat: {$class->grade}).",
            targetType: 'SchoolClass',
            targetId: $class->id
        );

        return redirect()->route('classes.index')
            ->with('success', 'Data kelas baru berhasil ditambahkan.');
    }

    /**
     * Display the specified class with student roster (Phase 23).
     */
    public function show(SchoolClass $class)
    {
        $class->load(['students' => function ($q) {
            $q->withCount('fingerprints')->orderBy('name');
        }]);

        return view('classes.show', compact('class'));
    }

    /**
     * Show the form for editing the specified class.
     */
    public function edit(SchoolClass $class)
    {
        return view('classes.edit', compact('class'));
    }

    /**
     * Update the specified class.
     */
    public function update(UpdateSchoolClassRequest $request, SchoolClass $class)
    {
        $class->update($request->validated());

        AuditLog::record(
            action: 'Perbarui Data Kelas',
            description: "Memperbarui rombel kelas: {$class->name} (Tingkat: {$class->grade}).",
            targetType: 'SchoolClass',
            targetId: $class->id
        );

        return redirect()->route('classes.index')
            ->with('success', 'Data kelas berhasil diperbarui.');
    }

    /**
     * Remove the specified class.
     */
    public function destroy(SchoolClass $class)
    {
        $className = $class->name;
        $classId = $class->id;

        // Safe deletion: students relation will have class_id set to null by DB foreign key constraint
        $class->delete();

        AuditLog::record(
            action: 'Hapus Data Kelas',
            description: "Menghapus rombel kelas: {$className}.",
            targetType: 'SchoolClass',
            targetId: $classId
        );

        return redirect()->route('classes.index')
            ->with('success', 'Data kelas berhasil dihapus.');
    }
}
