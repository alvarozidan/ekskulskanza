<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMembership;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pembina;
    private User $pembinaLain;
    private User $pengurus;
    private Extracurricular $ekskul;
    private AcademicYear $periode;
    private ExtracurricularMembership $m1;
    private ExtracurricularMembership $m2;
    private ExtracurricularMembership $mLain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->pembina = User::factory()->create(['role' => Role::Pembina]);
        $this->pembinaLain = User::factory()->create(['role' => Role::Pembina]);

        $this->ekskul = Extracurricular::create([
            'kode_ekskul' => 'PRM', 'nama_ekskul' => 'Pramuka', 'pembina_id' => $this->pembina->id,
        ]);
        $ekskulLain = Extracurricular::create([
            'kode_ekskul' => 'BSK', 'nama_ekskul' => 'Basket', 'pembina_id' => $this->pembinaLain->id,
        ]);

        $this->pengurus = User::factory()->create([
            'role' => Role::Pengurus, 'extracurricular_id' => $this->ekskul->id,
        ]);

        $this->periode = AcademicYear::create([
            'tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true, 'is_locked' => false,
        ]);

        $this->m1 = $this->anggota($this->ekskul, '1234567801', 'Ahmad');
        $this->m2 = $this->anggota($this->ekskul, '1234567802', 'Bunga');
        $this->mLain = $this->anggota($ekskulLain, '1234567803', 'Cahyo');
    }

    private function anggota(Extracurricular $ekskul, string $nisn, string $nama): ExtracurricularMembership
    {
        $siswa = Student::create([
            'nisn' => $nisn, 'nama_siswa' => $nama, 'jenis_kelamin' => 'L', 'status_aktif' => 'aktif',
        ]);

        return ExtracurricularMembership::create([
            'academic_year_id' => $this->periode->id,
            'extracurricular_id' => $ekskul->id,
            'student_id' => $siswa->id,
            'status_keanggotaan' => 'aktif',
        ]);
    }

    private function simpan(User $user, array $nilai)
    {
        return $this->actingAs($user)->put(route('grades.update', $this->ekskul), [
            'periode_id' => $this->periode->id,
            'nilai' => $nilai,
        ]);
    }

    public function test_pembina_bisa_menyimpan_predikat(): void
    {
        $this->simpan($this->pembina, [
            $this->m1->id => ['predikat' => 'A'],
            $this->m2->id => ['predikat' => 'C'],
        ])->assertSessionHas('success');

        $this->assertSame('A', $this->m1->fresh()->predikat->value);
        $this->assertSame('C', $this->m2->fresh()->predikat->value);
    }

    public function test_admin_bisa_menyimpan_predikat(): void
    {
        $this->simpan($this->admin, [$this->m1->id => ['predikat' => 'B']])->assertSessionHas('success');

        $this->assertSame('B', $this->m1->fresh()->predikat->value);
    }

    public function test_pengurus_tidak_boleh_mengakses_atau_mengubah_nilai(): void
    {
        $this->actingAs($this->pengurus)->get(route('grades.edit', $this->ekskul))->assertForbidden();
        $this->simpan($this->pengurus, [$this->m1->id => ['predikat' => 'A']])->assertForbidden();

        $this->assertNull($this->m1->fresh()->predikat);
    }

    public function test_pembina_ekskul_lain_ditolak(): void
    {
        $this->actingAs($this->pembinaLain)->get(route('grades.edit', $this->ekskul))->assertForbidden();
        $this->simpan($this->pembinaLain, [$this->m1->id => ['predikat' => 'A']])->assertForbidden();

        $this->assertNull($this->m1->fresh()->predikat);
    }

    public function test_predikat_selain_a_sampai_d_ditolak(): void
    {
        $this->simpan($this->pembina, [$this->m1->id => ['predikat' => 'X']])
            ->assertSessionHasErrors("nilai.{$this->m1->id}.predikat");

        $this->assertNull($this->m1->fresh()->predikat);
    }

    public function test_predikat_bisa_dikosongkan_kembali(): void
    {
        $this->m1->update(['predikat' => 'A']);

        $this->simpan($this->pembina, [$this->m1->id => ['predikat' => '']])->assertSessionHas('success');

        $this->assertNull($this->m1->fresh()->predikat);
    }

    public function test_membership_ekskul_lain_ditolak(): void
    {
        $this->simpan($this->pembina, [$this->mLain->id => ['predikat' => 'A']])
            ->assertSessionHas('error');

        $this->assertNull($this->mLain->fresh()->predikat);
    }

    public function test_periode_terkunci_menolak_penyimpanan(): void
    {
        $this->periode->update(['is_active' => false, 'is_locked' => true]);

        $this->simpan($this->pembina, [$this->m1->id => ['predikat' => 'A']])->assertSessionHas('error');

        $this->assertNull($this->m1->fresh()->predikat);
    }

    public function test_perubahan_tercatat_di_audit_log(): void
    {
        $this->simpan($this->pembina, [$this->m1->id => ['predikat' => 'A']]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'table_name' => 'extracurricular_memberships',
            'record_id' => $this->m1->id,
        ]);
    }

    public function test_menyimpan_predikat_yang_sama_tidak_membuat_log_baru(): void
    {
        $this->simpan($this->pembina, [$this->m1->id => ['predikat' => 'A']]);
        $this->simpan($this->pembina, [$this->m1->id => ['predikat' => 'A']]);

        $this->assertDatabaseCount('audit_logs', 1);
    }
}
