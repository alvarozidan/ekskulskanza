<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Extracurricular;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_dashboard_tiap_role_bisa_dibuka(): void
    {
        foreach (Role::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route($role->dashboardRoute(), ['bulan' => 'ngawur']))->assertOk();
        }
    }

    public function test_pembina_hanya_melihat_ekskulnya(): void
    {
        $saya = User::factory()->create(['role' => Role::Pembina]);
        $lain = User::factory()->create(['role' => Role::Pembina]);
        Extracurricular::create(['kode_ekskul' => 'PRM', 'nama_ekskul' => 'Pramuka', 'pembina_id' => $saya->id]);
        Extracurricular::create(['kode_ekskul' => 'BSK', 'nama_ekskul' => 'Basket', 'pembina_id' => $lain->id]);

        $this->actingAs($saya)->get(route('pembina.dashboard'))
            ->assertOk()
            ->assertSee('Pramuka')
            ->assertDontSee('Basket');
    }
}
