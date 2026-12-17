<?php

namespace App\Http\Controllers;

use App\Http\Requests\EkskulSessionRequest;
use App\Models\AcademicYear;
use App\Models\EkskulSession;
use App\Models\Extracurricular;
use App\Services\EkskulSessionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EkskulSessionController extends Controller
{
    public function __construct(private EkskulSessionService $service)
    {
    }

    public function index(Request $request, Extracurricular $extracurricular): View
    {
        $daftarPeriode = AcademicYear::orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();

        $periode = $daftarPeriode->firstWhere('id', (int) $request->input('periode'))
            ?? $daftarPeriode->firstWhere('is_active', true)
            ?? $daftarPeriode->first();

        $sessions = $periode
            ? EkskulSession::query()
                ->where('extracurricular_id', $extracurricular->id)
                ->where('academic_year_id', $periode->id)
                ->withCount('attendances')
                ->with('creator:id,nama')
                ->orderByDesc('tanggal')
                ->orderByDesc('sesi_ke')
                ->paginate(10)
                ->withQueryString()
            : null;

        return view('sessions.index', [
            'ekskul' => $extracurricular,
            'daftarPeriode' => $daftarPeriode,
            'periode' => $periode,
            'sessions' => $sessions,
        ]);
    }

    public function create(Extracurricular $extracurricular): View|RedirectResponse
    {
        $periode = AcademicYear::active()->first();

        if (! $periode) {
            return redirect()->route('sessions.index', $extracurricular)
                ->with('error', 'Belum ada periode aktif. Hubungi admin sekolah.');
        }

        return view('sessions.create', ['ekskul' => $extracurricular, 'periode' => $periode]);
    }

    public function store(EkskulSessionRequest $request, Extracurricular $extracurricular): RedirectResponse
    {
        try {
            $this->service->create($extracurricular, $request->validated(), $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('sessions.index', $extracurricular)
            ->with('success', 'Pertemuan berhasil ditambahkan.');
    }

    public function edit(EkskulSession $ekskulSession): View
    {
        return view('sessions.edit', [
            'sesi' => $ekskulSession->load(['extracurricular', 'academicYear']),
        ]);
    }

    public function update(EkskulSessionRequest $request, EkskulSession $ekskulSession): RedirectResponse
    {
        try {
            $this->service->update($ekskulSession, $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return $this->kembali($ekskulSession)->with('success', 'Pertemuan berhasil diperbarui.');
    }

    public function destroy(EkskulSession $ekskulSession): RedirectResponse
    {
        try {
            $this->service->delete($ekskulSession);
        } catch (DomainException $e) {
            return $this->kembali($ekskulSession)->with('error', $e->getMessage());
        }

        return $this->kembali($ekskulSession)->with('success', 'Pertemuan berhasil dihapus.');
    }

    private function kembali(EkskulSession $sesi): RedirectResponse
    {
        return redirect()->route('sessions.index', [
            'extracurricular' => $sesi->extracurricular_id,
            'periode' => $sesi->academic_year_id,
        ]);
    }
}
