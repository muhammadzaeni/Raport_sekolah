<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AnggotaRombel extends Model
{
    protected $fillable = [
        'anggota_rombel_id',
        'rombel_id',
        'siswa_id',
    ];

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }

    public function catatanWalas(): HasOne
    {
        return $this->hasOne(CatatanWalas::class);
    }

    public function nilaiEkskuls(): HasMany
    {
        return $this->hasMany(NilaiEkskul::class);
    }
}
