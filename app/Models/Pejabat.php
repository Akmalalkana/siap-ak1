<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nip', 'nama', 'jabatan', 'status'])]
class Pejabat extends Model
{
    protected $table = 'pejabat';

    public $timestamps = false;

    public function getIsActiveAttribute(): bool
    {
        return ((int) $this->status) === 1;
    }
}
