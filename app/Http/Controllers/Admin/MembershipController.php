<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKeanggotaan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MembershipRequest;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMembership;
use App\Models\Student;
use App\Services\MembershipService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MembershipController extends Controller
{
    public function __construct(private MembershipService $service)
    {
    }

    public function create(Request $request, Extracurricular $extracurricular): View|RedirectResponse
    {
        $periode = AcademicYear::find((int) $request->input('periode')) ?? AcademicYear::active()->first();

        if (! $periode) {
            return redirect()->route('extracurriculars.show', $extracurricular)
                ->with('error', 'Belum ada periode akademik. Buat atau aktifkan periode terlebih dahulu.');
        }

        if ($periode->is_locked) {
            return $this->kembaliKeEkskul($extracurricular->id, $periode->id)
                ->with('error', 'Periode '.$periode->label().' terkunci, anggota tidak dapat ditambah.');
        }

        $kataKunci = trim((string) $request->input('q'));

        // Sembunyikan siswa yang SUDAH anggota aktif di ekskul + periode ini.
        $sudahAnggota = ExtracurricularMembership::select('student_id')
            ->where('extracurricular_id', $extracurricular->id)
            ->where('academic_year_id', $periode->id)
            ->where('status_keanggotaan', StatusKeanggotaan::Aktif->value);

        $students = Student::aktif()
            ->search($kataKunci)
            ->whereNotIn('id', $sudahAnggota)
            ->with(['classHistories' => fn ($q) => $q->where('academic_year_id', $periode->id)])
            ->orderBy('nama_siswa')
            ->paginate(15)
            ->withQueryString();

        return view('admin.memberships.create', [
            'ekskul' => $extracurricular,
            'periode' => $periode,
            'students' => $students,
            'kataKunci' => $kataKunci,
        ]);
    }

    public function store(MembershipRequest $request, Extracurricular $extracurricular): RedirectResponse
    {
        $periode = AcademicYear::findOrFail($request->validated('periode_id'));

        try {
            $hasil = $this->service->register($extracurricular, $periode, $request->validated('student_ids'));
        } catch (DomainException $e) {
            return $this->kembaliKeEkskul($extracurricular->id, $periode->id)->with('error', $e->getMessage());
        }

        return $this->kembaliKeEkskul($extracurricular->id, $periode->id)->with(
            'success',
            "{$hasil['ditambahkan']} siswa ditambahkan, {$hasil['diaktifkan']} diaktifkan kembali, {$hasil['dilewati']} dilewati."
        );
    }

    public function leave(ExtracurricularMembership $membership): RedirectResponse
    {
        return $this->ubah($membership, StatusKeanggotaan::Keluar, 'Anggota berhasil dikeluarkan.');
    }

    public function reactivate(ExtracurricularMembership $membership): RedirectResponse
    {
        return $this->ubah($membership, StatusKeanggotaan::Aktif, 'Anggota berhasil diaktifkan kembali.');
    }

    private function ubah(ExtracurricularMembership $membership, StatusKeanggotaan $status, string $pesan): RedirectResponse
    {
        $kembali = $this->kembaliKeEkskul($membership->extracurricular_id, $membership->academic_year_id);

        try {
            $this->service->ubahStatus($membership, $status);
        } catch (DomainException $e) {
            return $kembali->with('error', $e->getMessage());
        }

        return $kembali->with('success', $pesan);
    }

    private function kembaliKeEkskul(int $ekskulId, int $periodeId): RedirectResponse
    {
        return redirect()->route('extracurriculars.show', ['extracurricular' => $ekskulId, 'periode' => $periodeId]);
    }
}
