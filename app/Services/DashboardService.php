<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\Semester;
use App\Enums\StatusAkun;
use App\Enums\StatusKeanggotaan;
use App\Models\AcademicYear;
use App\Models\EkskulSession;
use App\Models\Extracurricular;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardService
{
    /** Semua angka dashboard, sudah dibatasi sesuai hak akses user. */
    public function susun(User $user, ?AcademicYear $periode, Carbon $bulan): array
    {
        // visibleTo() = sumber pembatasan akses: semua data di bawah berasal dari daftar ini.
        $ekskul = Extracurricular::visibleTo($user)
            ->withCount([
                'memberships as anggota_count' => fn ($q) => $q
                    ->where('academic_year_id', $periode?->id)
                    ->where('status_keanggotaan', StatusKeanggotaan::Aktif->value),
                'ekskulSessions as pertemuan_count' => fn ($q) => $q
                    ->where('academic_year_id', $periode?->id),
            ])
            ->orderBy('nama_ekskul')
            ->get();

        $sesi = EkskulSession::query()
            ->whereIn('extracurricular_id', $ekskul->pluck('id'))
            ->where('academic_year_id', $periode?->id)
            ->with('extracurricular:id,nama_ekskul')
            ->withCount([
                'attendances as h' => fn ($q) => $q->where('status', 'H'),
                'attendances as s' => fn ($q) => $q->where('status', 'S'),
                'attendances as i' => fn ($q) => $q->where('status', 'I'),
                'attendances as a' => fn ($q) => $q->where('status', 'A'),
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('sesi_ke')
            ->get();

        $absensi = [
            'Hadir' => (int) $sesi->sum('h'),
            'Sakit' => (int) $sesi->sum('s'),
            'Izin' => (int) $sesi->sum('i'),
            'Alpa' => (int) $sesi->sum('a'),
        ];
        $total = array_sum($absensi);
        $persenHadir = $total ? (int) round($absensi['Hadir'] / $total * 100) : null;

        return [
            'ekskulList' => $ekskul,
            'kartu' => $this->kartu($user, $ekskul, $sesi->count(), $persenHadir),
            'grafik' => $this->grafikBulanan($periode, $sesi),
            'absensi' => $absensi,
            'persenHadir' => $persenHadir,
            'terbaru' => $sesi->take(5),
            'agenda' => $sesi->filter(fn ($s) => $s->tanggal->isSameMonth($bulan))->sortBy('tanggal')->values(),
        ];
    }

    /** @return array<int, array{label:string, angka:int|string, icon:string}> */
    private function kartu(User $user, Collection $ekskul, int $pertemuan, ?int $persen): array
    {
        $buat = fn (string $label, int|string $angka, string $icon) => compact('label', 'angka', 'icon');

        if ($user->isAdmin()) {
            $akun = fn (Role $role) => User::where('role', $role->value)
                ->where('status_akun', StatusAkun::Aktif->value)->count();

            return [
                $buat('Siswa aktif', Student::aktif()->count(), 'siswa'),
                $buat('Ekstrakurikuler', $ekskul->count(), 'ekskul'),
                $buat('Pembina', $akun(Role::Pembina), 'pengguna'),
                $buat('Pengurus', $akun(Role::Pengurus), 'pengguna'),
                $buat('Keanggotaan aktif', (int) $ekskul->sum('anggota_count'), 'siswa'),
            ];
        }

        return [
            $buat('Ekstrakurikuler', $ekskul->count(), 'ekskul'),
            $buat('Anggota aktif', (int) $ekskul->sum('anggota_count'), 'siswa'),
            $buat('Pertemuan', $pertemuan, 'kalender'),
            $buat('Kehadiran', $persen === null ? '-' : $persen.'%', 'pengguna'),
        ];
    }

    /** Hadir vs tidak hadir per bulan. Dikelompokkan di PHP agar jalan di MySQL dan SQLite. */
    private function grafikBulanan(?AcademicYear $periode, Collection $sesi): array
    {
        if (! $periode) {
            return [];
        }

        [$awal, $akhir] = explode('/', $periode->tahun_ajaran);
        [$tahun, $mulai] = $periode->semester === Semester::Ganjil ? [(int) $awal, 7] : [(int) $akhir, 1];

        $bulan = collect(range($mulai, $mulai + 5))->map(fn ($m) => sprintf('%d-%02d', $tahun, $m));
        $perBulan = $sesi->groupBy(fn ($s) => $s->tanggal->format('Y-m'));

        return $bulan->merge($perBulan->keys())->unique()->sort()->values()
            ->map(function (string $kunci) use ($perBulan) {
                $isi = $perBulan->get($kunci, collect());

                return [
                    'label' => Carbon::createFromFormat('!Y-m', $kunci)->translatedFormat('M'),
                    'hadir' => (int) $isi->sum('h'),
                    'tidak' => (int) ($isi->sum('s') + $isi->sum('i') + $isi->sum('a')),
                ];
            })->all();
    }
}
