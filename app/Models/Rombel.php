<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rombel extends Model
{
    protected $fillable = [
        'rombongan_belajar_id',
        'tahun_ajaran_id',
        'nama',
        'tingkat_pendidikan_id',
        'fase',
        'kurikulum',
        'jenis_rombel',
        'ptk_id',
        'wali_kelas_gtk_id',
    ];

    public function scopeReguler($query)
    {
        return $query->where('jenis_rombel', 'reguler');
    }

    public function getDisplayNamaAttribute(): string
    {
        $clean = trim((string) preg_replace('/^kelas\s+/i', '', (string) $this->nama));

        return $clean !== '' ? $clean : (string) $this->nama;
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(Gtk::class, 'wali_kelas_gtk_id');
    }

    public function anggotaRombels(): HasMany
    {
        return $this->hasMany(AnggotaRombel::class);
    }

    public function pembelajarans(): HasMany
    {
        return $this->hasMany(Pembelajaran::class);
    }
}
