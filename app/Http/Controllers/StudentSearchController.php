<?php

namespace App\Http\Controllers;

use App\Enums\StatusKeanggotaan;
use App\Enums\StatusSiswa;
use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentSearchController extends Controller
{
    /** Menghasilkan saran siswa sesuai cakupan akses pengguna yang sedang login. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $term = trim((string) $request->query('q', ''));
        $periode = AcademicYear::active()->first();

        $students = Student::query()
            ->when(mb_strlen($term) >= 2, fn ($query) => $query->search($term))
            ->when(mb_strlen($term) < 2, fn ($query) => $query->whereRaw('1 = 0'))
            ->when(! $user->isAdmin(), function ($query) use ($user, $periode) {
                if (! $periode) {
                    $query->whereRaw('1 = 0');
                    return;
                }

                $query->whereHas('memberships', function ($membership) use ($user, $periode) {
                    $membership
                        ->where('academic_year_id', $periode->id)
                        ->where('status_keanggotaan', StatusKeanggotaan::Aktif->value)
                        ->whereHas('extracurricular', fn ($ekskul) => $ekskul->visibleTo($user));
                });
            })
            ->with(['classHistories' => fn ($query) => $query
                ->when($periode, fn ($history) => $history->where('academic_year_id', $periode->id))
                ->latest('id')])
            ->orderBy('nama_siswa')
            ->limit(8)
            ->get();

        return view('students.search-results', compact('students', 'user'));
    }

    /** Profil baca-saja yang hanya dapat dibuka jika siswa terdaftar di ekskul pengguna. */
    public function show(Request $request, Student $student): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isPembina() || $user->isPengurus(), 403);

        $periode = AcademicYear::active()->first();
        abort_unless($periode, 404);

        $keanggotaan = $student->memberships()
            ->with('extracurricular')
            ->where('academic_year_id', $periode->id)
            ->where('status_keanggotaan', StatusKeanggotaan::Aktif->value)
            ->whereHas('extracurricular', fn ($query) => $query->visibleTo($user))
            ->get();

        abort_if($keanggotaan->isEmpty(), 404);

        $student->load(['classHistories' => fn ($query) => $query
            ->where('academic_year_id', $periode->id)]);

        return view('students.show', compact('student', 'periode', 'keanggotaan'));
    }
}
