<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAjaran extends Model
{
    protected $fillable = [
        'kode_semester',
        'tahun_ajaran',
        'semester',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function rombels(): HasMany
    {
        return $this->hasMany(Rombel::class);
    }

    public static function active(): ?self
    {
        return self::where('is_active', true)->first() ?? self::latest('id')->first();
    }
}
