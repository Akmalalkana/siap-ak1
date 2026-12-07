<?php

namespace App\Services;

use App\Models\Pekerja;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NomorPendaftaranService
{
    /**
     * Generate sequential AK/I registration number: 500.15.8/{ddmmyy}/{0001}
     * Resets annually and uses row-level locking inside a transaction to prevent duplicates.
     */
    public function generate(?Carbon $tanggal = null): string
    {
        $now = $tanggal ?? now();
        $tahun = $now->format('Y');
        $formatTgl = $now->format('dmy');

        $driver = DB::connection()->getDriverName();

        $query = Pekerja::query()
            ->where('tanggal', 'like', "{$tahun}-%")
            ->lockForUpdate();

        $maxSequence = match ($driver) {
            'sqlite' => (int) $query->selectRaw('MAX(CAST(SUBSTR(nomor, -4) AS INTEGER)) as max_id')->value('max_id'),
            default => (int) $query->selectRaw('MAX(CAST(RIGHT(nomor, 4) AS UNSIGNED)) as max_id')->value('max_id'),
        };

        $urutan = $maxSequence + 1;

        return sprintf('500.15.8/%s/%04d', $formatTgl, $urutan);
    }
}
