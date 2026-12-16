<?php

namespace App\Console\Commands;

use App\Models\Rapat;
use Illuminate\Console\Command;

class PerbaruiStatusRapat extends Command
{
    protected $signature = 'rapat:perbarui-status';

    protected $description = 'Perbarui status rapat otomatis (dijadwalkan, segera, berlangsung, selesai)';

    public function handle(): int
    {
        $jumlah = Rapat::sinkronkanStatus();

        $this->info("{$jumlah} rapat diperbarui.");

        return self::SUCCESS;
    }
}