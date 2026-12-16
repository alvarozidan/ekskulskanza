<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusKeanggotaan;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMembership;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pembina;
    private Extracurricular $ekskul;
    private AcademicYear $periode;
    private Student $siswa1;
    private Student $siswa2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->pembina = User::factory()->create(['role' => Role::Pembina]);

        $this->ekskul = Extracurricular::create([
            'kode_ekskul' => 'PRM', 'nama_ekskul' => 'Pramuka', 'pembina_id' => $this->pembina->id,
        ]);

        $this->periode = AcademicYear::create([
            'tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true, 'is_locked' => false,
        ]);

        $this->siswa1 = Student::create([
            'nisn' => '1234567801', 'nama_siswa' => 'Ahmad', 'jenis_kelamin' => 'L', 'status_aktif' => 'aktif',
        ]);
        $this->siswa2 = Student::create([
            'nisn' => '1234567802', 'nama_siswa' => 'Bunga', 'jenis_kelamin' => 'P', 'status_aktif' => 'aktif',
        ]);
    }

    private function daftar(User $user, array $ids, ?AcademicYear $periode = null)
    {
        return $this->actingAs($user)->post(route('admin.memberships.store', $this->ekskul), [
            'periode_id' => ($periode ?? $this->periode)->id,
            'student_ids' => $ids,
        ]);
    }

    public function test_admin_bisa_menambah_anggota_dan_duplikat_dilewati(): void
    {
        $this->daftar($this->admin, [$this->siswa1->id, $this->siswa2->id])->assertRedirect();
        $this->assertDatabaseCount('extracurricular_memberships', 2);

        $this->daftar($this->admin, [$this->siswa1->id])->assertRedirect();
        $this->assertDatabaseCount('extracurricular_memberships', 2); // tidak bertambah
    }

    public function test_periode_terkunci_menolak_penambahan_anggota(): void
    {
        $terkunci = AcademicYear::create([
            'tahun_ajaran' => '2025/2026', 'semester' => 'Genap', 'is_active' => false, 'is_locked' => true,
        ]);

        $this->daftar($this->admin, [$this->siswa1->id], $terkunci)->assertSessionHas('error');
        $this->assertDatabaseCount('extracurricular_memberships', 0);
    }

    public function test_pembina_tidak_boleh_mengelola_keanggotaan(): void
    {
        $this->daftar($this->pembina, [$this->siswa1->id])->assertForbidden();
        $this->assertDatabaseCount('extracurricular_memberships', 0);
    }

    public function test_keluarkan_lalu_aktifkan_kembali_memakai_baris_yang_sama(): void
    {
        $this->daftar($this->admin, [$this->siswa1->id]);
        $m = ExtracurricularMembership::firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.memberships.leave', $m))->assertRedirect();
        $this->assertSame(StatusKeanggotaan::Keluar, $m->fresh()->status_keanggotaan);

        $this->daftar($this->admin, [$this->siswa1->id]); // daftar ulang = aktifkan kembali
        $this->assertDatabaseCount('extracurricular_memberships', 1);
        $this->assertSame(StatusKeanggotaan::Aktif, $m->fresh()->status_keanggotaan);
    }
}
