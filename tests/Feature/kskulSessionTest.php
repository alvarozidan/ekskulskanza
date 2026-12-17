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

class EkskulSessionTest extends TestCase
{
    use RefreshDatabase;

    private User $pembina;
    private User $pembinaLain;
    private User $pengurus;
    private Extracurricular $ekskul;
    private AcademicYear $periode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pembina = User::factory()->create(['role' => Role::Pembina]);
        $this->pembinaLain = User::factory()->create(['role' => Role::Pembina]);

        $this->ekskul = Extracurricular::create([
            'kode_ekskul' => 'PRM', 'nama_ekskul' => 'Pramuka', 'pembina_id' => $this->pembina->id,
        ]);

        $this->pengurus = User::factory()->create([
            'role' => Role::Pengurus, 'extracurricular_id' => $this->ekskul->id,
        ]);

        $this->periode = AcademicYear::create([
            'tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true, 'is_locked' => false,
        ]);
    }

    private function data(array $ubah = []): array
    {
        return array_merge(['tanggal' => '2026-12-14', 'sesi_ke' => 1, 'materi_kegiatan' => 'Baris-berbaris'], $ubah);
    }

    private function buatSesi(): EkskulSession
    {
        return EkskulSession::create($this->data() + [
            'academic_year_id' => $this->periode->id,
            'extracurricular_id' => $this->ekskul->id,
            'created_by' => $this->pembina->id,
        ]);
    }

    public function test_pembina_dan_pengurus_bisa_membuat_pertemuan(): void
    {
        $this->actingAs($this->pembina)
            ->post(route('sessions.store', $this->ekskul), $this->data())->assertRedirect();

        $this->actingAs($this->pengurus)
            ->post(route('sessions.store', $this->ekskul), $this->data(['sesi_ke' => 2]))->assertRedirect();

        $this->assertDatabaseCount('ekskul_sessions', 2);
        $this->assertDatabaseHas('ekskul_sessions', [
            'sesi_ke' => 2,
            'created_by' => $this->pengurus->id,
            'academic_year_id' => $this->periode->id,
        ]);
    }

    public function test_pembina_ekskul_lain_ditolak(): void
    {
        $this->actingAs($this->pembinaLain)
            ->post(route('sessions.store', $this->ekskul), $this->data())->assertForbidden();

        $this->actingAs($this->pembinaLain)
            ->get(route('sessions.index', $this->ekskul))->assertForbidden();

        $this->assertDatabaseCount('ekskul_sessions', 0);
    }

    public function test_id_periode_dari_request_diabaikan(): void
    {
        $lain = AcademicYear::create([
            'tahun_ajaran' => '2025/2026', 'semester' => 'Genap', 'is_active' => false, 'is_locked' => false,
        ]);

        $this->actingAs($this->pembina)->post(route('sessions.store', $this->ekskul), $this->data() + [
            'academic_year_id' => $lain->id,
            'extracurricular_id' => 999,
        ]);

        $this->assertDatabaseHas('ekskul_sessions', [
            'academic_year_id' => $this->periode->id,
            'extracurricular_id' => $this->ekskul->id,
        ]);
    }

    public function test_pertemuan_duplikat_ditolak(): void
    {
        $this->actingAs($this->pembina)->post(route('sessions.store', $this->ekskul), $this->data());
        $this->actingAs($this->pembina)
            ->post(route('sessions.store', $this->ekskul), $this->data())
            ->assertSessionHasErrors('sesi_ke');

        $this->assertDatabaseCount('ekskul_sessions', 1);
    }

    public function test_pengurus_tidak_boleh_mengubah_atau_menghapus(): void
    {
        $sesi = $this->buatSesi();

        $this->actingAs($this->pengurus)
            ->put(route('sessions.update', $sesi), $this->data(['sesi_ke' => 2]))->assertForbidden();
        $this->actingAs($this->pengurus)
            ->delete(route('sessions.destroy', $sesi))->assertForbidden();

        $this->assertSame(1, $sesi->fresh()->sesi_ke);
    }

    public function test_periode_terkunci_menolak_ubah_dan_hapus(): void
    {
        $sesi = $this->buatSesi();
        $this->periode->update(['is_active' => false, 'is_locked' => true]);

        $this->actingAs($this->pembina)
            ->put(route('sessions.update', $sesi), $this->data(['sesi_ke' => 2]))
            ->assertSessionHas('error');
        $this->actingAs($this->pembina)
            ->delete(route('sessions.destroy', $sesi))->assertSessionHas('error');

        $this->assertSame(1, $sesi->fresh()->sesi_ke);
        $this->assertDatabaseCount('ekskul_sessions', 1);
    }

    public function test_pertemuan_yang_sudah_ada_absensi_tidak_bisa_dihapus(): void
    {
        $sesi = $this->buatSesi();

        $siswa = Student::create([
            'nisn' => '1234567801', 'nama_siswa' => 'Ahmad', 'jenis_kelamin' => 'L', 'status_aktif' => 'aktif',
        ]);
        $anggota = ExtracurricularMembership::create([
            'academic_year_id' => $this->periode->id,
            'extracurricular_id' => $this->ekskul->id,
            'student_id' => $siswa->id,
            'status_keanggotaan' => 'aktif',
        ]);
        EkskulAttendance::create(['session_id' => $sesi->id, 'membership_id' => $anggota->id, 'status' => 'H']);

        $this->actingAs($this->pembina)
            ->delete(route('sessions.destroy', $sesi))->assertSessionHas('error');

        $this->assertDatabaseHas('ekskul_sessions', ['id' => $sesi->id]);
    }

    public function test_pertemuan_kosong_bisa_dihapus_dan_tercatat_di_audit(): void
    {
        $sesi = $this->buatSesi();

        $this->actingAs($this->pembina)->delete(route('sessions.destroy', $sesi))->assertSessionHas('success');

        $this->assertDatabaseMissing('ekskul_sessions', ['id' => $sesi->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'delete', 'table_name' => 'ekskul_sessions', 'record_id' => $sesi->id,
        ]);
    }
}
