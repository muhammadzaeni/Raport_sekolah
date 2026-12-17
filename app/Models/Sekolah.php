<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sekolah extends Model
{
    protected $fillable = [
        'sekolah_id',
        'npsn',
        'nama',
        'nss',
        'status_sekolah',
        'nama_yayasan',
        'alamat_jalan',
        'desa_kelurahan',
        'kecamatan',
        'kabupaten_kota',
        'provinsi',
        'kode_pos',
        'nomor_telepon',
        'email',
        'website',
        'kepala_sekolah',
        'nip_kepsek',
    ];
}
