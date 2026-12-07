<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'nomor',
    'tanggal',
    'nik',
    'nama',
    'telpon',
    'tempat',
    'tl',
    'jk',
    'status',
    'agama',
    'id_kabupaten',
    'id_kecamatan',
    'id_kelurahan',
    'id_desa',
    'alamat',
    'pendidikan',
    'id_jurusan',
    'tahun_lulus',
    'keterampilan1',
    'keterampilan2',
    'keterampilan3',
    'penempatan',
    'jabatan',
])]
class Pekerja extends Model
{
    protected $table = 'pekerja';

    public $timestamps = false;

    public const PENDIDIKAN_OPTIONS = [
        'TT SD', 'SD', 'MI', 'SMP', 'MTS', 'SMA', 'SMK', 'MA',
        'DI', 'DII', 'DIII', 'DIV', 'S1', 'S2',
    ];

    public const JENIS_KELAMIN_OPTIONS = ['Laki-laki', 'Perempuan'];

    public const STATUS_PERKAWINAN_OPTIONS = [
        'Kawin', 'Belum Kawin', 'Cerai Mati', 'Cerai Hidup',
    ];

    public const AGAMA_OPTIONS = [
        'Islam', 'Kristen', 'Katolik', 'Budha', 'Hindu', 'Konghucu',
    ];

    public function kabupaten(): BelongsTo
    {
        return $this->belongsTo(Kabupaten::class, 'id_kabupaten');
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'id_kecamatan');
    }

    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Kelurahan::class, 'id_kelurahan');
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class, 'id_desa');
    }

    public function jurusanRef(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class, 'id_jurusan');
    }

    public function getNamaJurusanAttribute(): string
    {
        return (string) ($this->jurusanRef?->nama ?? '');
    }

    public function getTanggalLahirCarbonAttribute(): ?Carbon
    {
        $raw = trim((string) ($this->tl ?? ''));
        if ($raw === '' || $raw === '0000-00-00') {
            return null;
        }

        try {
            return Carbon::parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    public function getTtlAttribute(): string
    {
        $date = $this->tanggal_lahir_carbon;
        $tgl = $date ? $date->format('d-m-Y') : '-';

        return trim(($this->tempat ?? '') . ', ' . $tgl, ', ');
    }

    public function getUmurAttribute(): ?int
    {
        return $this->tanggal_lahir_carbon?->age;
    }

    public function getAlamatDomisiliAttribute(): string
    {
        $parts = [trim((string) $this->alamat)];

        if ($this->desa?->nama) {
            $parts[] = 'DS. ' . $this->desa->nama;
        }
        if ($this->kelurahan?->nama) {
            $parts[] = 'Kel. ' . $this->kelurahan->nama;
        }
        if ($this->kecamatan?->nama) {
            $parts[] = 'KEC. ' . $this->kecamatan->nama;
        }
        if ($this->kabupaten?->nama) {
            $parts[] = 'KAB. ' . $this->kabupaten->nama;
        }

        return trim(implode(' ', array_filter($parts)));
    }

    public static function parseManualDate(?string $input): ?string
    {
        $raw = trim((string) ($input ?? ''));
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $raw, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }

            return null;
        }

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $raw, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }

            return null;
        }

        return null;
    }

    public static function formatTanggalIndo(?Carbon $date, bool $uppercaseMonth = false, string $separator = ' '): string
    {
        if (! $date) {
            return '-';
        }

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $month = $months[(int) $date->format('n')] ?? '';
        if ($uppercaseMonth) {
            $month = strtoupper($month);
        }

        return $date->format('d') . $separator . $month . $separator . $date->format('Y');
    }
}
