<?php

namespace App\Http\Controllers;

use App\Http\Requests\NilaiRequest;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Services\GradeService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GradeController extends Controller
{
    public function __construct(private GradeService $service)
    {
    }

    public function edit(Request $request, Extracurricular $extracurricular): View
    {
        $daftarPeriode = AcademicYear::orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();

        $periode = $daftarPeriode->firstWhere('id', (int) $request->input('periode'))
            ?? $daftarPeriode->firstWhere('is_active', true)
            ?? $daftarPeriode->first();

        return view('grades.edit', [
            'ekskul' => $extracurricular,
            'daftarPeriode' => $daftarPeriode,
            'periode' => $periode,
            'anggota' => $periode ? $this->service->daftarAnggota($extracurricular, $periode) : collect(),
            'terkunci' => $periode?->is_locked ?? true,
        ]);
    }

    public function update(NilaiRequest $request, Extracurricular $extracurricular): RedirectResponse
    {
        $periode = AcademicYear::findOrFail($request->validated('periode_id'));

        try {
            $hasil = $this->service->simpan($extracurricular, $periode, $request->validated('nilai'));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('grades.edit', ['extracurricular' => $extracurricular->id, 'periode' => $periode->id])
            ->with('success', "Nilai tersimpan: {$hasil['diubah']} diubah, {$hasil['tetap']} tidak berubah.");
    }
}
