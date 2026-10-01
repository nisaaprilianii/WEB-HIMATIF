<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_mahasiswa_tidak_bisa_membuka_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_bisa_membuka_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Fikri Alfathir']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Selamat Datang, Fikri!')
            ->assertSee('Data Mahasiswa')
            ->assertSee('Perlu Perhatian');
    }

    public function test_pengurus_bisa_membuka_dashboard(): void
    {
        $this->actingAs(User::factory()->pengurus()->create())
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_admin_nonaktif_ditolak(): void
    {
        $this->actingAs(User::factory()->admin()->nonaktif()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
