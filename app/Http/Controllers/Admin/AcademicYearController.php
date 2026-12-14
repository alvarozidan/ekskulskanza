<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcademicYearRequest;
use App\Models\AcademicYear;
use App\Services\AcademicYearService;
use Closure;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function __construct(private AcademicYearService $service)
    {
    }

    public function index(): View
    {
        return view('admin.academic-years.index', [
            'periodeList' => AcademicYear::orderByDesc('tahun_ajaran')
                ->orderByDesc('semester')
                ->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('admin.academic-years.create');
    }

    public function store(AcademicYearRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()->route('admin.academic-years.index')
            ->with('success', 'Periode berhasil ditambahkan.');
    }

    public function edit(AcademicYear $academicYear): View|RedirectResponse
    {
        if ($academicYear->is_locked) {
            return redirect()->route('admin.academic-years.index')
                ->with('error', 'Periode terkunci dan tidak dapat diubah. Buka kunci terlebih dahulu.');
        }

        return view('admin.academic-years.edit', ['periode' => $academicYear]);
    }

    public function update(AcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        return $this->jalankan(
            fn () => $this->service->update($academicYear, $request->validated()),
            'Periode berhasil diperbarui.'
        );
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        return $this->jalankan(fn () => $this->service->delete($academicYear), 'Periode berhasil dihapus.');
    }

    public function activate(AcademicYear $academicYear): RedirectResponse
    {
        return $this->jalankan(fn () => $this->service->activate($academicYear), 'Periode berhasil diaktifkan.');
    }

    public function lock(AcademicYear $academicYear): RedirectResponse
    {
        return $this->jalankan(fn () => $this->service->lock($academicYear), 'Periode berhasil dikunci.');
    }

    public function unlock(AcademicYear $academicYear): RedirectResponse
    {
        return $this->jalankan(fn () => $this->service->unlock($academicYear), 'Kunci periode berhasil dibuka.');
    }

    /** Jalankan aksi Service; pelanggaran aturan bisnis diubah jadi pesan error di layar. */
    private function jalankan(Closure $aksi, string $pesanSukses): RedirectResponse
    {
        try {
            $aksi();
        } catch (DomainException $e) {
            return redirect()->route('admin.academic-years.index')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.academic-years.index')->with('success', $pesanSukses);
    }
}
