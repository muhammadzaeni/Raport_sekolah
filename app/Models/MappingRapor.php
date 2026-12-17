<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MappingRapor extends Model
{
    public const KELOMPOK_OPTIONS = [
        'Mata Pelajaran Wajib',
        'Mata Pelajaran Pilihan',
        'Muatan Lokal',
    ];

    protected $fillable = [
        'tingkat_pendidikan_id',
        'mata_pelajaran_id',
        'nama_mapel',
        'nama_lokal',
        'kelompok',
        'nomor_urut',
    ];

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class);
    }

    public static function normalizeKelompok(?string $kelompok): string
    {
        return match ($kelompok) {
            'Mata Pelajaran Wajib', 'Umum' => 'Mata Pelajaran Wajib',
            'Mata Pelajaran Pilihan', 'Pilihan' => 'Mata Pelajaran Pilihan',
            'Muatan Lokal', 'Khas Yayasan' => 'Muatan Lokal',
            default => 'Mata Pelajaran Wajib',
        };
    }
}
