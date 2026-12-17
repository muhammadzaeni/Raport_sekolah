<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembelajaran extends Model
{
    protected $fillable = [
        'pembelajaran_id',
        'rombel_id',
        'mata_pelajaran_id',
        'gtk_id',
        'ptk_id_dapodik',
        'nama_mapel_dapodik',
        'kkp',
    ];

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class);
    }

    public function gtk(): BelongsTo
    {
        return $this->belongsTo(Gtk::class);
    }

    public function tujuanPembelajarans(): HasMany
    {
        return $this->hasMany(TujuanPembelajaran::class)->orderBy('urutan');
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }
}
