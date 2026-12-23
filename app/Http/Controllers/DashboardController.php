<?php

namespace App\Http\Controllers;

use App\Models\Extracurricular;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** /dashboard: arahkan ke dashboard sesuai role. */
    public function index(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return redirect()->route($user->role->dashboardRoute());
    }

    public function admin(Request $request): View
    {
        return $this->tampilkan($request->user(), 'Dashboard Admin');
    }

    public function pembina(Request $request): View
    {
        return $this->tampilkan($request->user(), 'Dashboard Pembina');
    }

    public function pengurus(Request $request): View
    {
        return $this->tampilkan($request->user(), 'Dashboard Pengurus');
    }

    private function tampilkan(User $user, string $judul): View
    {
        $periode = \App\Models\AcademicYear::active()->first();

        $ekskulSaya = Extracurricular::visibleTo($user)
            ->withCount([
                'memberships as anggota_count' => fn($q) => $q
                    ->where('academic_year_id', $periode?->id)
                    ->where('status_keanggotaan', 'aktif'),
                'ekskulSessions as pertemuan_count' => fn($q) => $q
                    ->where('academic_year_id', $periode?->id),
            ])
            ->withMax(
                ['ekskulSessions as pertemuan_terakhir' => fn($q) => $q->where('academic_year_id', $periode?->id)],
                'tanggal'
            )
            ->orderBy('nama_ekskul')
            ->get();

        $ringkasan = $user->isAdmin()
            ? [
                'Siswa aktif' => \App\Models\Student::aktif()->count(),
                'Ekstrakurikuler' => $ekskulSaya->count(),
                'Keanggotaan aktif' => $ekskulSaya->sum('anggota_count'),
                'Pertemuan' => $ekskulSaya->sum('pertemuan_count'),
            ]
            : [];

        return view('dashboard.index', compact('judul', 'ekskulSaya', 'ringkasan', 'periode'));
    }
}
