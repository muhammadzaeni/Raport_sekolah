<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Gtk extends Model
{
    protected $fillable = [
        'ptk_id',
        'ptk_terdaftar_id',
        'nama',
        'gelar_depan',
        'gelar_belakang',
        'nip',
        'nuptk',
        'nik',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_ptk',
        'status_kepegawaian',
        'email',
        'no_hp',
    ];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'ptk_id', 'ptk_id');
    }

    public function pembelajarans(): HasMany
    {
        return $this->hasMany(Pembelajaran::class);
    }

    public function rombelPerwalian(): HasMany
    {
        return $this->hasMany(Rombel::class, 'wali_kelas_gtk_id');
    }

    public function getNamaLengkapAttribute(): string
    {
        $nama = trim((string) ($this->nama ?? ''));
        $depan = trim((string) ($this->gelar_depan ?? ''));
        $belakang = trim((string) ($this->gelar_belakang ?? ''));

        $full = ($depan !== '' ? $depan.' ' : '').$nama;
        if ($belakang !== '') {
            $full .= ', '.ltrim($belakang, ', ');
        }

        return $full;
    }

    public static function ensureForUser(User $user, ?array $roles = null): void
    {
        $roleSlugs = $roles ?? $user->roles()->pluck('slug')->all();
        $gtkRoles = ['guru', 'walas', 'pembina', 'bk', 'kepsek'];

        if (empty(array_intersect($roleSlugs, $gtkRoles))) {
            return;
        }

        if ($user->ptk_id && self::where('ptk_id', $user->ptk_id)->exists()) {
            return;
        }

        $ptkId = $user->ptk_id ?: ('lokal-ptk-'.Str::uuid());

        self::create([
            'ptk_id' => $ptkId,
            'nama' => $user->name,
            'gelar_depan' => $user->gelar_depan,
            'gelar_belakang' => $user->gelar_belakang,
            'email' => $user->email,
            'jenis_ptk' => in_array('guru', $roleSlugs, true) ? 'Guru Mapel' : 'GTK',
        ]);

        $user->update(['ptk_id' => $ptkId]);
    }
}
