<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanWalas extends Model
{
    protected $fillable = [
        'anggota_rombel_id',
        'sakit',
        'izin',
        'tanpa_keterangan',
        'catatan',
        'status_naik_kelas',
    ];

    public function anggotaRombel(): BelongsTo
    {
        return $this->belongsTo(AnggotaRombel::class);
    }
}
