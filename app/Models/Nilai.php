<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Nilai extends Model
{
    protected $fillable = [
        'pembelajaran_id',
        'anggota_rombel_id',
        'nilai_akhir',
        'tp_tercapai',
        'tp_perlu_bimbingan',
        'deskripsi_tercapai',
        'deskripsi_bimbingan',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'tp_tercapai' => 'array',
            'tp_perlu_bimbingan' => 'array',
            'is_locked' => 'boolean',
        ];
    }

    public function pembelajaran(): BelongsTo
    {
        return $this->belongsTo(Pembelajaran::class);
    }

    public function anggotaRombel(): BelongsTo
    {
        return $this->belongsTo(AnggotaRombel::class);
    }
}
