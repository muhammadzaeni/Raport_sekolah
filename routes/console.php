<?php

use Illuminate\Support\Facades\Schedule;

// Opsional: sinkronisasi otomatis setiap malam saat berjalan di server lokal
Schedule::command('dapodik:sync')->dailyAt('23:00');
