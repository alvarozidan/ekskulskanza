<?php

namespace App\Services;

use App\Enums\StatusKeanggotaan;
use App\Enums\StatusSiswa;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\Student;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class StudentImportService
{
    public function __construct(
        private StudentService $students,
        private MembershipService $memberships,
    ) {
    }

    /** Periksa semua baris. Tidak menyimpan apa pun. */
    public function analisis(array $rows): array
    {
        $periode = AcademicYear::active()->first();
        $ekskul = Extracurricular::all()->keyBy(fn ($e) => $this->kunciNama($e->nama_ekskul));
        $hasil = $this->gabungkan($rows);

        $terdaftar = Student::whereIn('nisn', array_column($hasil, 'nisn'))
            ->with([
                'classHistories' => fn ($q) => $q->where('academic_year_id', $periode?->id),
                'memberships' => fn ($q) => $q->where('academic_year_id', $periode?->id),
            ])
            ->get()
            ->keyBy('nisn');

        foreach ($hasil as &$h) {
            $siswa = $terdaftar->get($h['nisn']);
            $daftar = $h['kode'];

            $salah = array_filter($daftar, fn ($k) => ! $ekskul->has($k));
            if ($salah !== []) {
                $h['error'][] = 'Nama ekskul tidak dikenal: '.implode(', ', $salah);
            }

            if ($daftar !== [] && ! $periode) {
                $h['error'][] = 'Belum ada periode aktif.';
            }

            if ($h['error'] !== []) {
                $h['status'] = 'Error';

                continue;
            }

            if ($siswa && $siswa->status_aktif !== StatusSiswa::Aktif && $daftar !== []) {
                $h['catatan'] = 'Siswa tidak aktif, ekskul dilewati.';
                $daftar = [];
            }

            if (! $periode && $h['kelas'] !== '') {
                $h['catatan'] = 'Belum ada periode aktif, kelas tidak disimpan.';
            }

            $sudahAktif = $siswa
                ? $siswa->memberships
                    ->where('status_keanggotaan', StatusKeanggotaan::Aktif)
                    ->pluck('extracurricular_id')->all()
                : [];

            $h['ekskul_baru'] = array_values(array_filter(
                $daftar,
                fn ($k) => ! in_array($ekskul[$k]->id, $sudahAktif)
            ));

            if (! $siswa) {
                $h['status'] = 'Baru';

                continue;
            }

            $berubah = $siswa->nama_siswa !== $h['nama_siswa']
                || $siswa->jenis_kelamin->value !== $h['jenis_kelamin']
                || ($periode && $h['kelas'] !== '' && $siswa->classHistories->first()?->kelas !== $h['kelas'])
                || $h['ekskul_baru'] !== [];

            $h['status'] = $berubah ? 'Diperbarui' : 'Tidak berubah';
        }
        unset($h);

        return $hasil;
    }

    /** @return array{baru:int, diperbarui:int, keanggotaan:int, gagal:int} */
    public function simpan(array $rows): array
    {
        $hasil = $this->analisis($rows); // diperiksa ulang, data bisa sudah berubah
        $periode = AcademicYear::active()->first();
        $ekskul = Extracurricular::all()->keyBy(fn ($e) => $this->kunciNama($e->nama_ekskul));
        $ringkasan = ['baru' => 0, 'diperbarui' => 0, 'keanggotaan' => 0, 'gagal' => 0];

        foreach ($hasil as $h) {
            if ($h['status'] === 'Error') {
                $ringkasan['gagal']++;

                continue;
            }

            if ($h['status'] === 'Tidak berubah') {
                continue;
            }

            try {
                // Satu siswa satu transaksi: masuk lengkap atau tidak sama sekali.
                $jumlah = DB::transaction(function () use ($h, $periode, $ekskul) {
                    $data = [
                        'nisn' => $h['nisn'],
                        'nama_siswa' => $h['nama_siswa'],
                        'jenis_kelamin' => $h['jenis_kelamin'],
                        'kelas' => $h['kelas'],
                    ];

                    $siswa = Student::where('nisn', $h['nisn'])->first();
                    $siswa = $siswa
                        ? $this->students->update($siswa, $data)
                        : $this->students->create($data + ['status_aktif' => 'aktif']);

                    $jumlah = 0;
                    foreach ($h['ekskul_baru'] as $kode) {
                        $r = $this->memberships->register($ekskul[$kode], $periode, [$siswa->id]);
                        $jumlah += $r['ditambahkan'] + $r['diaktifkan'];
                    }

                    return $jumlah;
                });

                $ringkasan[$h['status'] === 'Baru' ? 'baru' : 'diperbarui']++;
                $ringkasan['keanggotaan'] += $jumlah;
            } catch (DomainException|UniqueConstraintViolationException) {
                $ringkasan['gagal']++;
            }
        }

        return $ringkasan;
    }

    /** Validasi tiap baris, lalu gabungkan baris dengan NISN yang sama. */
    private function gabungkan(array $rows): array
    {
        $hasil = [];

        foreach ($rows as $nomor => $row) {
            $data = [
                'nisn' => trim((string) ($row['nisn'] ?? '')),
                'nama_siswa' => trim((string) ($row['nama_siswa'] ?? '')),
                'jenis_kelamin' => strtoupper(trim((string) ($row['jenis_kelamin'] ?? ''))),
                'kelas' => strtoupper(trim((string) ($row['kelas'] ?? ''))),
            ];
            $kode = preg_split('/[,;]/', (string) ($row['nama_ekskul'] ?? ''));
            $kode = array_values(array_unique(array_filter(array_map(fn ($n) => $this->kunciNama($n), $kode))));

            $error = Validator::make($data, [
                'nisn' => ['required', 'regex:/^\d{10}$/'],
                'nama_siswa' => ['required', 'max:255'],
                'jenis_kelamin' => ['required', 'in:L,P'],
                'kelas' => ['max:20'],
            ], [
                'nisn.regex' => 'NISN harus 10 digit (cek nol di depan).',
                'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
            ])->errors()->all();

            $kunci = $data['nisn'] !== '' ? 'n'.$data['nisn'] : 'b'.$nomor;

            if (! isset($hasil[$kunci])) {
                $hasil[$kunci] = $data + [
                    'baris' => [$nomor], 'kode' => $kode, 'error' => $error,
                    'ekskul_baru' => [], 'catatan' => '', 'status' => '',
                ];

                continue;
            }

            $h = &$hasil[$kunci];
            $h['baris'][] = $nomor;
            $h['kode'] = array_values(array_unique(array_merge($h['kode'], $kode)));
            $h['error'] = array_merge($h['error'], $error);

            if ($h['nama_siswa'] !== $data['nama_siswa']
                || $h['jenis_kelamin'] !== $data['jenis_kelamin']
                || ($h['kelas'] !== '' && $data['kelas'] !== '' && $h['kelas'] !== $data['kelas'])) {
                $h['error'][] = 'Data berbeda pada NISN yang sama.';
            }

            $h['kelas'] = $h['kelas'] ?: $data['kelas'];
            $h['error'] = array_values(array_unique($h['error']));
            unset($h);
        }

        return array_values($hasil);
    }

    private function kunciNama(string $nama): string
    {
        return Str::upper(Str::squish($nama));
    }
}
