<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['nama', 'jabatan', 'status', 'username', 'password'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'user';

    public $timestamps = false;

    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return [
            'status' => UserRole::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->status === UserRole::Admin;
    }

    public function roleLabel(): string
    {
        return $this->status instanceof UserRole
            ? $this->status->label()
            : UserRole::Pegawai->label();
    }
}
