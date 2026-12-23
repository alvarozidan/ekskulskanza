<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.password');
    }

    public function update(Request $request, AuditLogService $audit): RedirectResponse
    {
        $data = $request->validate(
            [
                'current_password' => ['required', 'current_password'],
                'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
            ],
            [
                'current_password.current_password' => 'Kata sandi lama salah.',
                'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
            ],
            ['current_password' => 'Kata sandi lama', 'password' => 'Kata sandi baru']
        );

        $user = $request->user();

        DB::transaction(function () use ($user, $data, $audit) {
            $user->update(['password' => $data['password']]); // di-hash otomatis
            $audit->record('update', $user, null, ['password' => '[diubah]']);
        });

        // Keluarkan sesi di perangkat lain.
        DB::table(config('session.table'))
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $request->session()->regenerate();

        return back()->with('success', 'Kata sandi berhasil diganti.');
    }
}
