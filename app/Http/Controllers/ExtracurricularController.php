<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Enums\StatusKeanggotaan;
use App\Http\Requests\ExtracurricularRequest;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMembership;
use App\Models\User;
use App\Services\ExtracurricularService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExtracurricularController extends Controller
{
    public function __construct(private ExtracurricularService $service)
    {
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $periode = AcademicYear::active()->first();
        $kataKunci = trim((string) $request->input('q'));

        $ekskulList = Extracurricular::query()
            ->visibleTo($user)                       // pembina/pengurus hanya melihat miliknya
            ->with('pembina')
            ->withCount([
                'memberships as anggota_count' => fn ($q) => $q
                    ->where('academic_year_id', $periode?->id)
                    ->where('status_keanggotaan', StatusKeanggotaan::Aktif->value),
                'ekskulSessions as pertemuan_count' => fn ($q) => $q
                    ->where('academic_year_id', $periode?->id),
            ])
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $query->where(function ($w) use ($kataKunci) {
                    $w->where('nama_ekskul', 'like', "%{$kataKunci}%")
                      ->orWhere('kode_ekskul', 'like', "%{$kataKunci}%");
                });
            })
            ->orderBy('nama_ekskul')
            ->paginate(10)
            ->withQueryString();

        return view('extracurriculars.index', [
            'ekskulList' => $ekskulList,
            'periode' => $periode,
            'kataKunci' => $kataKunci,
        ]);
    }

    public function show(Request $request, Extracurricular $extracurricular): View
    {
        $extracurricular->load(['pembina', 'pengurus']);

        $daftarPeriode = AcademicYear::orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();

        // Periode yang dipilih; jika tidak ada/tidak valid, pakai periode aktif.
        $periode = $daftarPeriode->firstWhere('id', (int) $request->input('periode'))
            ?? $daftarPeriode->firstWhere('is_active', true)
            ?? $daftarPeriode->first();

        $anggota = null;
        $jumlahAnggotaAktif = 0;
        $jumlahPertemuan = 0;

        if ($periode) {
            $anggota = ExtracurricularMembership::query()
                ->where('extracurricular_memberships.extracurricular_id', $extracurricular->id)
                ->where('extracurricular_memberships.academic_year_id', $periode->id)
                ->join('students', 'students.id', '=', 'extracurricular_memberships.student_id')
                ->orderBy('students.nama_siswa')
                ->select('extracurricular_memberships.*')
                ->with(['student.classHistories' => fn ($q) => $q->where('academic_year_id', $periode->id)])
                ->paginate(15)
                ->withQueryString();

            $jumlahAnggotaAktif = $extracurricular->memberships()
                ->where('academic_year_id', $periode->id)
                ->where('status_keanggotaan', StatusKeanggotaan::Aktif->value)
                ->count();

            $jumlahPertemuan = $extracurricular->ekskulSessions()
                ->where('academic_year_id', $periode->id)
                ->count();
        }

        return view('extracurriculars.show', [
            'ekskul' => $extracurricular,
            'daftarPeriode' => $daftarPeriode,
            'periode' => $periode,
            'anggota' => $anggota,
            'jumlahAnggotaAktif' => $jumlahAnggotaAktif,
            'jumlahPertemuan' => $jumlahPertemuan,
        ]);
    }

    public function create(): View
    {
        return view('extracurriculars.create', ['pembinaOptions' => $this->pembinaOptions()]);
    }

    public function store(ExtracurricularRequest $request): RedirectResponse
    {
        $ekskul = $this->service->create($request->validated());

        return redirect()->route('extracurriculars.show', $ekskul)
            ->with('success', 'Ekstrakurikuler berhasil ditambahkan.');
    }

    public function edit(Extracurricular $extracurricular): View
    {
        return view('extracurriculars.edit', [
            'ekskul' => $extracurricular,
            'pembinaOptions' => $this->pembinaOptions($extracurricular->pembina_id),
        ]);
    }

    public function update(ExtracurricularRequest $request, Extracurricular $extracurricular): RedirectResponse
    {
        $this->service->update($extracurricular, $request->validated());

        return redirect()->route('extracurriculars.show', $extracurricular)
            ->with('success', 'Ekstrakurikuler berhasil diperbarui.');
    }

    public function destroy(Extracurricular $extracurricular): RedirectResponse
    {
        try {
            $this->service->delete($extracurricular);
        } catch (DomainException $e) {
            return redirect()->route('extracurriculars.show', $extracurricular)->with('error', $e->getMessage());
        }

        return redirect()->route('extracurriculars.index')->with('success', 'Ekstrakurikuler berhasil dihapus.');
    }

    /** @return array<int, string> */
    private function pembinaOptions(?int $pembinaSaatIni = null): array
    {
        return User::query()
            ->where('role', Role::Pembina->value)
            ->where(function ($q) use ($pembinaSaatIni) {
                $q->where('status_akun', StatusAkun::Aktif->value);
                if ($pembinaSaatIni) {
                    $q->orWhere('id', $pembinaSaatIni);
                }
            })
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->all();
    }
}
