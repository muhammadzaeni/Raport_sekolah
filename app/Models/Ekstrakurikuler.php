<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ekstrakurikuler extends Model
{
    protected $fillable = ['rombongan_belajar_id', 'nama', 'pembina_gtk_id'];

    public function pembina(): BelongsTo
    {
        return $this->belongsTo(Gtk::class, 'pembina_gtk_id');
    }

    public function nilaiEkskuls(): HasMany
    {
        return $this->hasMany(NilaiEkskul::class);
    }
}
