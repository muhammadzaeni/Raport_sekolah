<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'gelar_depan',
        'gelar_belakang',
        'username',
        'email',
        'password',
        'ptk_id',
        'peserta_didik_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function gtk(): HasOne
    {
        return $this->hasOne(Gtk::class, 'ptk_id', 'ptk_id');
    }

    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class, 'peserta_didik_id', 'peserta_didik_id');
    }

    public function hasRole(string|array $roles): bool
    {
        $slugs = is_array($roles) ? $roles : explode('|', $roles);
        return $this->roles->pluck('slug')->intersect($slugs)->isNotEmpty();
    }

    public function syncRoleSlugs(array $slugs): void
    {
        $roleIds = Role::whereIn('slug', $slugs)->pluck('id')->all();
        $this->roles()->sync($roleIds);
    }

    public function getEffectiveGelarDepanAttribute(): string
    {
        return trim((string) ($this->gelar_depan ?? $this->gtk?->gelar_depan ?? ''));
    }

    public function getEffectiveGelarBelakangAttribute(): string
    {
        return trim((string) ($this->gelar_belakang ?? $this->gtk?->gelar_belakang ?? ''));
    }

    public function getNamaLengkapAttribute(): string
    {
        $nama = trim((string) ($this->name ?? ''));
        $depan = $this->effective_gelar_depan;
        $belakang = $this->effective_gelar_belakang;

        $full = ($depan !== '' ? $depan.' ' : '').$nama;
        if ($belakang !== '') {
            $full .= ', '.ltrim($belakang, ', ');
        }

        return $full;
    }
}
