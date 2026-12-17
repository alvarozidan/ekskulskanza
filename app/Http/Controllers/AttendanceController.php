<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Models\EkskulSession;
use App\Services\AttendanceService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $service)
    {
    }

    public function edit(EkskulSession $ekskulSession): View
    {
        $ekskulSession->load(['extracurricular', 'academicYear']);

        return view('attendance.edit', [
            'sesi' => $ekskulSession,
            'anggota' => $this->service->daftarAnggota($ekskulSession),
            'absensi' => $ekskulSession->attendances()->get()->keyBy('membership_id'),
            'terkunci' => $ekskulSession->academicYear->is_locked,
        ]);
    }

    public function update(AttendanceRequest $request, EkskulSession $ekskulSession): RedirectResponse
    {
        try {
            $hasil = $this->service->save($ekskulSession, $request->validated('absensi'));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('sessions.index', [
            'extracurricular' => $ekskulSession->extracurricular_id,
            'periode' => $ekskulSession->academic_year_id,
        ])->with('success', "Absensi tersimpan: {$hasil['baru']} baru, {$hasil['diubah']} diubah, {$hasil['tetap']} tidak berubah.");
    }
}
