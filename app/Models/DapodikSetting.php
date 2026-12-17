<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DapodikSetting extends Model
{
    protected $fillable = [
        'nama_aplikasi',
        'base_url',
        'npsn',
        'token',
        'semester_id',
        'mode_koneksi',
        'nama_yayasan',
        'nama_kepsek',
        'gelar_depan_kepsek',
        'gelar_belakang_kepsek',
        'nip_kepsek',
        'kota_rapor',
        'tanggal_rapor',
        'logo_sekolah_path',
        'kop_sekolah_path',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'tanggal_rapor' => 'date',
            'last_synced_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        return self::firstOrCreate([], [
            'nama_aplikasi' => 'eRapor_SMA_Swasta',
            'base_url' => config('dapodik.base_url', 'http://localhost:5774'),
            'npsn' => config('dapodik.npsn'),
            'semester_id' => '20261',
            'mode_koneksi' => 'direct_local',
            'kota_rapor' => 'Kab. Bogor',
        ]);
    }

    public function getFormattedTanggalRaporAttribute(): string
    {
        $date = $this->tanggal_rapor ?? now();

        return $date->copy()->locale('id')->translatedFormat('d F Y');
    }

    public function getTitiMangsaAttribute(): string
    {
        $kota = trim((string) ($this->kota_rapor ?? '')) ?: 'Kab. Bogor';

        return $kota.', '.$this->formatted_tanggal_rapor;
    }

    public function getNamaKepsekLengkapAttribute(): ?string
    {
        $nama = trim((string) ($this->nama_kepsek ?? ''));
        if ($nama === '') {
            return null;
        }

        $depan = trim((string) ($this->gelar_depan_kepsek ?? ''));
        $belakang = trim((string) ($this->gelar_belakang_kepsek ?? ''));

        $full = ($depan !== '' ? $depan.' ' : '').$nama;
        if ($belakang !== '') {
            $full .= ', '.ltrim($belakang, ', ');
        }

        return $full;
    }
}
