<?php

namespace App\Console\Commands;

use App\Services\DapodikSyncService;
use Illuminate\Console\Command;

class SyncDapodikCommand extends Command
{
    protected $signature = 'dapodik:sync {--simulasi : Jalankan dengan data simulasi}';
    protected $description = 'Tarik data Sekolah, GTK, Rombel, dan Peserta Didik dari Web Service Dapodik';

    public function handle(DapodikSyncService $service): int
    {
        $this->info('Memulai sinkronisasi data Dapodik...');

        if ($this->option('simulasi')) {
            $result = $service->syncSimulationData();
            $this->info('Sinkronisasi simulasi selesai. User baru: '.($result['provisioned_users'] ?? 0));
            return self::SUCCESS;
        }

        $result = $service->syncAll();
        foreach ($result as $key => $val) {
            if (is_array($val)) {
                $status = $val['status'] ?? '-';
                $detail = $val['count'] ?? ($val['error'] ?? '');
                $this->line("- {$key}: {$status} ({$detail})");
            } else {
                $this->line("- {$key}: {$val}");
            }
        }

        $this->info('Sinkronisasi selesai.');
        return self::SUCCESS;
    }
}
