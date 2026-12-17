<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    protected $fillable = [
        'peserta_didik_id',
        'nisn',
        'nipd',
        'nik',
        'nama',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'alamat_jalan',
        'nama_ayah',
        'nama_ibu',
        'nama_wali',
        'pekerjaan_ortu',
        'no_telp_ortu',
        'sekolah_asal',
        'foto_path',
    ];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    public function anggotaRombels(): HasMany
    {
        return $this->hasMany(AnggotaRombel::class);
    }
}
