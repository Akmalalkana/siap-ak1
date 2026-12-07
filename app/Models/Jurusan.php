<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['pendidikan', 'nama', 'ket'])]
class Jurusan extends Model
{
    protected $table = 'jurusan';

    public $timestamps = false;

    public function pekerjas(): HasMany
    {
        return $this->hasMany(Pekerja::class, 'id_jurusan');
    }

    public static function normalizeNama(string $raw): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($raw)) ?? '';

        return mb_strtoupper($collapsed, 'UTF-8');
    }
}
