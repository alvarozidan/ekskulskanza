<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\User;
use App\Services\DashboardService;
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

    public function admin(Request $request): View
    {
        return $this->tampilkan($request, 'Dashboard Admin');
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
