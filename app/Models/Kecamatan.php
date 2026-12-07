<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['id_kabupaten', 'nama', 'ket'])]
class Kecamatan extends Model
{
    protected $table = 'kecamatan';

    public $timestamps = false;

    public function kabupaten(): BelongsTo
    {
        return $this->belongsTo(Kabupaten::class, 'id_kabupaten');
    }

    public function desas(): HasMany
    {
        return $this->hasMany(Desa::class, 'id_kecamatan');
    }

    public function kelurahans(): HasMany
    {
        return $this->hasMany(Kelurahan::class, 'id_kecamatan');
    }

    public function pekerjas(): HasMany
    {
        return $this->hasMany(Pekerja::class, 'id_kecamatan');
    }
}
