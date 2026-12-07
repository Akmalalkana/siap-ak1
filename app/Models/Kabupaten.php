<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'ket'])]
class Kabupaten extends Model
{
    protected $table = 'kabupaten';

    public $timestamps = false;

    public function kecamatans(): HasMany
    {
        return $this->hasMany(Kecamatan::class, 'id_kabupaten');
    }

    public function desas(): HasMany
    {
        return $this->hasMany(Desa::class, 'id_kabupaten');
    }

    public function kelurahans(): HasMany
    {
        return $this->hasMany(Kelurahan::class, 'id_kabupaten');
    }

    public function pekerjas(): HasMany
    {
        return $this->hasMany(Pekerja::class, 'id_kabupaten');
    }
}
