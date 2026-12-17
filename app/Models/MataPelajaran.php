<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataPelajaran extends Model
{
    protected $fillable = [
        'mata_pelajaran_id',
        'kode',
        'nama',
        'kelompok',
        'urutan',
    ];

    public function pembelajarans(): HasMany
    {
        return $this->hasMany(Pembelajaran::class);
    }
}
