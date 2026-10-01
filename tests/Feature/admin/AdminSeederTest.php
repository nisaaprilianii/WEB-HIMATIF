<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_admin_aktif_dan_tidak_menduplikasi(): void
    {
        config(['himatif.admin.email' => 'admin@contoh.test', 'himatif.admin.password' => 'rahasia123']);

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@contoh.test')->count());

        $admin = User::where('email', 'admin@contoh.test')->first();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(UserStatus::Aktif, $admin->status);
    }
}
