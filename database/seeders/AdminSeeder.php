<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Membuat akun admin pertama dari config/himatif.php → 'admin' (diisi lewat .env).
     * Bila ADMIN_PASSWORD kosong, password acak dibuat dan ditampilkan SEKALI di terminal.
     */
    public function run(): void
    {
        $config = config('himatif.admin');
        $email = $config['email'];
        $password = $config['password'] ?: Str::password(16);

        $user = User::firstOrNew(['email' => $email]);

        if ($user->exists) {
            $this->command?->info("Admin {$email} sudah ada, dilewati.");

            return;
        }

        $user->forceFill([
            'name' => $config['name'],
            'password' => $password,
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
            'email_verified_at' => now(),
        ])->save();

        $this->command?->info("Admin dibuat: {$email}");

        if (! $config['password']) {
            $this->command?->warn("Password sementara: {$password}  ← simpan & segera ganti.");
        }
    }
}