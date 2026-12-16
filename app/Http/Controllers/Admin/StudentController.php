<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusSiswa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudentRequest;
use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\StudentClassHistory;
use App\Services\StudentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(private StudentService $service)
    {
    }

    public function index(Request $request): View
    {
        $periode = AcademicYear::active()->first();
        $status = StatusSiswa::tryFrom((string) $request->input('status'));
        $kelas = trim((string) $request->input('kelas'));
        $kataKunci = trim((string) $request->input('q'));

        $students = Student::query()
            ->search($kataKunci)
            ->with(['classHistories' => fn ($q) => $q->where('academic_year_id', $periode?->id)])
            ->when($status, fn ($q) => $q->where('status_aktif', $status->value))
            ->when($kelas !== '' && $periode, fn ($q) => $q->whereHas(
                'classHistories',
                fn ($h) => $h->where('academic_year_id', $periode->id)->where('kelas', $kelas)
            ))
            ->orderBy('nama_siswa')
            ->paginate(10)
            ->withQueryString();

        $kelasOptions = $periode
            ? StudentClassHistory::where('academic_year_id', $periode->id)
                ->distinct()->orderBy('kelas')->pluck('kelas')
            : collect();

        return view('admin.students.index', [
            'students' => $students,
            'periode' => $periode,
            'kelasOptions' => $kelasOptions,
            'kataKunci' => $kataKunci,
            'filterKelas' => $kelas,
            'filterStatus' => $status?->value,
        ]);
    }

    public function create(): View
    {
        return view('admin.students.create', [
            'periode' => AcademicYear::active()->first(),
        ]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()->route('admin.students.index')->with('success', 'Siswa berhasil ditambahkan.');
    }

    public function edit(Student $student): View
    {
        $periode = AcademicYear::active()->first();
        $student->load(['classHistories.academicYear']);

        return view('admin.students.edit', [
            'siswa' => $student,
            'periode' => $periode,
            'kelasSaatIni' => $student->classHistories->firstWhere('academic_year_id', $periode?->id)?->kelas,
        ]);
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $this->service->update($student, $request->validated());

        return redirect()->route('admin.students.index')->with('success', 'Data siswa berhasil diperbarui.');
    }
}
