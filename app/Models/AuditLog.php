<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

class AuditLog extends Model
{
    protected $table = 'audit_log';

    public $timestamps = false;

    protected $fillable = [
        'created_at',
        'user_id',
        'username',
        'ip_address',
        'action',
        'entity',
        'entity_id',
        'detail',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'user_id' => 'integer',
            'entity_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function record(
        string $action,
        ?string $entity = null,
        ?int $entityId = null,
        ?string $detail = null,
        ?User $actor = null
    ): void {
        try {
            $user = $actor ?? auth()->user();
            $req = request();

            self::query()->create([
                'created_at' => now()->format('Y-m-d H:i:s'),
                'user_id' => $user?->id,
                'username' => $user ? mb_substr((string) $user->username, 0, 100) : null,
                'ip_address' => mb_substr((string) ($req?->ip() ?: '127.0.0.1'), 0, 45),
                'action' => mb_substr($action, 0, 50),
                'entity' => $entity !== null ? mb_substr($entity, 0, 50) : null,
                'entity_id' => $entityId,
                'detail' => $detail !== null ? mb_substr($detail, 0, 250) : null,
            ]);
        } catch (Throwable) {
            // Jangan gagalkan transaksi utama jika tabel audit_log belum siap
        }
    }
}
