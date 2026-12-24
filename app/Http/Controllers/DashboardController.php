<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StatusKeanggotaan;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\User;
use App\Models\ExtracurricularMembership;
use App\Models\Student;
use App\Services\DashboardService;
use App\Enums\StatusAkun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $service)
    {
    }

    /** /dashboard: arahkan ke dashboard sesuai role. */
    public function index(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return redirect()->route($user->role->dashboardRoute());
    }

    /** Admin hanya melihat data ekskul, pembina, dan pengurus. */
    public function admin(): View
    {
        $periode = AcademicYear::active()->first();

        $ekskulList = Extracurricular::query()
            ->with(['pembina', 'pengurus'])
            ->withCount([
                'memberships as anggota_count' => fn ($q) => $q
                    ->where('academic_year_id', $periode?->id)
                    ->where('status_keanggotaan', StatusKeanggotaan::Aktif->value),
                'ekskulSessions as pertemuan_count' => fn ($q) => $q
                    ->where('academic_year_id', $periode?->id),
            ])
            ->withMax([
                'ekskulSessions as pertemuan_terakhir' => fn ($q) => $q
                    ->where('academic_year_id', $periode?->id),
            ], 'tanggal')
            ->orderBy('nama_ekskul')
            ->get();

        $peringatan = [];
        foreach ($ekskulList as $ekskul) {
            if (! $ekskul->pembina->isAktif()) {
                $peringatan[] = [
                    'ekskul' => $ekskul,
                    'pesan' => 'akun pembinanya ('.$ekskul->pembina->nama.') nonaktif.',
                ];
            }

            if ($ekskul->pengurus->where('status_akun', StatusAkun::Aktif)->isEmpty()) {
                $peringatan[] = ['ekskul' => $ekskul, 'pesan' => 'belum punya pengurus aktif.'];
            }
        }

        return view('dashboard.admin', [
            'ekskulList' => $ekskulList,
            'peringatan' => $peringatan,
            'jumlahSiswa' => Student::aktif()->count(),
            // distinct: siswa yang ikut 2 ekskul tetap dihitung 1 orang.
            'siswaIkutEkskul' => ExtracurricularMembership::query()
                ->where('academic_year_id', $periode?->id)
                ->where('status_keanggotaan', StatusKeanggotaan::Aktif->value)
                ->whereHas('student', fn ($q) => $q->aktif())
                ->distinct()
                ->count('student_id'),
            'pembinaList' => User::where('role', Role::Pembina->value)
                ->with('ekskulDibina')->orderBy('nama')->get(),
            'pengurusList' => User::where('role', Role::Pengurus->value)
                ->with('extracurricular')->orderBy('nama')->get(),
        ]);
    }

    public function pembina(Request $request): View
    {
        return $this->tampilkan($request, 'Dashboard Pembina');
    }

    public function pengurus(Request $request): View
    {
        return $this->tampilkan($request, 'Dashboard Pengurus');
    }

    private function tampilkan(Request $request, string $judul): View
    {
        $periode = AcademicYear::active()->first();

        // Parameter ?bulan=2026-12 untuk kalender. Format salah = pakai bulan ini.
        $input = (string) $request->query('bulan');
        $bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $input)
            ? Carbon::createFromFormat('!Y-m', $input)
            : now()->startOfMonth();

        return view('dashboard.index', [
            'judul' => $judul,
            'periode' => $periode,
            'bulan' => $bulan,
        ] + $this->service->susun($request->user(), $periode, $bulan));
    }
}

