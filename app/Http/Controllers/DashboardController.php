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
        return view('dashboard.placeholder', [
            'judul' => $judul,
            // visibleTo() memastikan tiap role hanya melihat ekskul miliknya.
            'ekskulSaya' => Extracurricular::visibleTo($user)
                ->orderBy('nama_ekskul')
                ->get(),
        ]);
    }
}
