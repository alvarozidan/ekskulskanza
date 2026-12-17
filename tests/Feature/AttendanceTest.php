<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\EkskulAttendance;
use App\Models\EkskulSession;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMembership;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $pembina;
    private User $pembinaLain;
    private User $pengurus;
    private AcademicYear $periode;
    private EkskulSession $sesi;
    private ExtracurricularMembership $aktif1;
    private ExtracurricularMembership $aktif2;
    private ExtracurricularMembership $keluar;
    private ExtracurricularMembership $ekskulLain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pembina = User::factory()->create(['role' => Role::Pembina]);
        $this->pembinaLain = User::factory()->create(['role' => Role::Pembina]);

        $ekskul = Extracurricular::create([
            'kode_ekskul' => 'PRM',
            'nama_ekskul' => 'Pramuka',
            'pembina_id' => $this->pembina->id,
        ]);
        $ekskulLain = Extracurricular::create([
            'kode_ekskul' => 'BSK',
            'nama_ekskul' => 'Basket',
            'pembina_id' => $this->pembinaLain->id,
        ]);

        $this->pengurus = User::factory()->create(['role' => Role::Pengurus, 'extracurricular_id' => $ekskul->id]);

        $this->periode = AcademicYear::create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
            'is_locked' => false,
        ]);

        $this->sesi = EkskulSession::create([
            'academic_year_id' => $this->periode->id,
            'extracurricular_id' => $ekskul->id,
            'tanggal' => '2026-12-14',
            'sesi_ke' => 1,
            'created_by' => $this->pembina->id,
        ]);

        $this->aktif1 = $this->anggota($ekskul, '1234567801', 'Ahmad', 'aktif');
        $this->aktif2 = $this->anggota($ekskul, '1234567802', 'Bunga', 'aktif');
        $this->keluar = $this->anggota($ekskul, '1234567803', 'Cahyo', 'keluar');
        $this->ekskulLain = $this->anggota($ekskulLain, '1234567804', 'Dinda', 'aktif');
    }

    private function anggota(Extracurricular $ekskul, string $nisn, string $nama, string $status): ExtracurricularMembership
    {
        $siswa = Student::create([
            'nisn' => $nisn,
            'nama_siswa' => $nama,
            'jenis_kelamin' => 'L',
            'status_aktif' => 'aktif',
        ]);

        return ExtracurricularMembership::create([
            'academic_year_id' => $this->periode->id,
            'extracurricular_id' => $ekskul->id,
            'student_id' => $siswa->id,
            'status_keanggotaan' => $status,
        ]);
    }

    private function simpan(User $user, array $absensi)
    {
        return $this->actingAs($user)->put(route('attendance.update', $this->sesi), ['absensi' => $absensi]);
    }

    public function test_pengurus_bisa_menyimpan_absensi(): void
    {
        $this->simpan($this->pengurus, [
            $this->aktif1->id => ['status' => 'H'],
            $this->aktif2->id => ['status' => 'S', 'catatan' => 'Demam'],
        ])->assertRedirect();

        $this->assertDatabaseCount('ekskul_attendances', 2);
        $this->assertDatabaseHas('ekskul_attendances', [
            'membership_id' => $this->aktif2->id,
            'status' => 'S',
            'catatan' => 'Demam',
        ]);
    }

    public function test_simpan_ulang_mengubah_data_tanpa_membuat_duplikat(): void
    {
        $this->simpan($this->pembina, [$this->aktif1->id => ['status' => 'H']]);
        $this->simpan($this->pembina, [$this->aktif1->id => ['status' => 'A']]);

        $this->assertDatabaseCount('ekskul_attendances', 1);
        $this->assertDatabaseHas('ekskul_attendances', ['membership_id' => $this->aktif1->id, 'status' => 'A']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'update', 'table_name' => 'ekskul_attendances']);
    }

    public function test_membership_dari_ekskul_lain_ditolak(): void
    {
        $this->simpan($this->pembina, [$this->ekskulLain->id => ['status' => 'H']])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('ekskul_attendances', 0);
    }

    public function test_anggota_keluar_tanpa_catatan_lama_ditolak(): void
    {
        $this->simpan($this->pembina, [$this->keluar->id => ['status' => 'H']])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('ekskul_attendances', 0);
    }

    public function test_anggota_keluar_dengan_catatan_lama_tetap_bisa_dikoreksi(): void
    {
        EkskulAttendance::create([
            'session_id' => $this->sesi->id,
            'membership_id' => $this->keluar->id,
            'status' => 'H',
        ]);

        $this->simpan($this->pembina, [$this->keluar->id => ['status' => 'I']])->assertSessionHas('success');

        $this->assertDatabaseHas('ekskul_attendances', ['membership_id' => $this->keluar->id, 'status' => 'I']);
    }

    public function test_status_tidak_valid_ditolak(): void
    {
        $this->simpan($this->pembina, [$this->aktif1->id => ['status' => 'X']])
            ->assertSessionHasErrors("absensi.{$this->aktif1->id}.status");

        $this->assertDatabaseCount('ekskul_attendances', 0);
    }

    public function test_pembina_ekskul_lain_tidak_boleh_mengakses(): void
    {
        $this->actingAs($this->pembinaLain)->get(route('attendance.edit', $this->sesi))->assertForbidden();
        $this->simpan($this->pembinaLain, [$this->aktif1->id => ['status' => 'H']])->assertForbidden();

        $this->assertDatabaseCount('ekskul_attendances', 0);
    }

    public function test_periode_terkunci_menolak_penyimpanan(): void
    {
        $this->periode->update(['is_active' => false, 'is_locked' => true]);

        $this->simpan($this->pembina, [$this->aktif1->id => ['status' => 'H']])->assertSessionHas('error');

        $this->assertDatabaseCount('ekskul_attendances', 0);
    }

    public function test_halaman_hanya_menampilkan_anggota_aktif(): void
    {
        $this->actingAs($this->pembina)->get(route('attendance.edit', $this->sesi))
            ->assertOk()
            ->assertSee('Ahmad')
            ->assertSee('Bunga')
            ->assertDontSee('Cahyo')
            ->assertDontSee('Dinda');
    }

    public function test_debug_akses(): void
    {
        dump(
            'class policy ada: ' . var_export(class_exists(\App\Policies\EkskulSessionPolicy::class), true),
            'method kelolaAbsensi ada: ' . var_export(method_exists(\App\Policies\EkskulSessionPolicy::class, 'kelolaAbsensi'), true),
            'pembina boleh view ekskul: ' . var_export($this->pembina->can('view', $this->sesi->extracurricular), true),
            'pembina boleh kelolaAbsensi: ' . var_export($this->pembina->can('kelolaAbsensi', $this->sesi), true),
        );

        $this->assertTrue(true);
    }
}
