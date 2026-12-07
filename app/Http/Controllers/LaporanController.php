<?php

namespace App\Http\Controllers;

use App\Models\Jurusan;
use App\Models\Kecamatan;
use App\Models\Pekerja;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Shuchkin\SimpleXLSXGen;

class LaporanController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $pekerjas = $this->buildQuery($filters)
            ->paginate(self::PER_PAGE, ['*'], 'page', 1);
        $initialPayload = $this->formatPaginatorPayload($pekerjas);

        $kecamatans = Kecamatan::query()->orderBy('nama')->get();

        return view('laporan.index', compact('pekerjas', 'initialPayload', 'kecamatans', 'filters'));
    }

    public function filter(Request $request): JsonResponse
    {
        $filters = $this->extractFilters($request);
        $page = max(1, $request->integer('page', 1));

        $paginator = $this->buildQuery($filters)
            ->paginate(self::PER_PAGE, ['*'], 'page', $page);

        return response()->json($this->formatPaginatorPayload($paginator));
    }

    public function keterampilanOptions(Request $request): JsonResponse
    {
        $rawPendidikan = $request->input('pendidikan', []);
        $pendidikan = is_array($rawPendidikan)
            ? array_values(array_filter(array_map(static fn (mixed $v): string => trim((string) $v), $rawPendidikan)))
            : [];

        $validPendidikan = array_values(array_intersect($pendidikan, Pekerja::PENDIDIKAN_OPTIONS));

        if ($validPendidikan === []) {
            return response()->json([
                'jurusans' => [],
                'ket1' => [],
                'ket2' => [],
                'ket3' => [],
            ]);
        }

        $jurusans = Jurusan::query()
            ->whereIn('pendidikan', $validPendidikan)
            ->orderBy('pendidikan')
            ->orderBy('nama')
            ->get(['id', 'pendidikan', 'nama']);

        return response()->json([
            'jurusans' => $jurusans,
            'ket1' => $this->distinctSkillsForColumn('keterampilan1', $validPendidikan),
            'ket2' => $this->distinctSkillsForColumn('keterampilan2', $validPendidikan),
            'ket3' => $this->distinctSkillsForColumn('keterampilan3', $validPendidikan),
        ]);
    }

    public function exportExcel(Request $request): Response
    {
        $filters = $this->extractFilters($request);
        $rows = $this->buildQuery($filters)->get();

        $namaKecamatan = 'SEMUA KECAMATAN';
        if ($filters['kecamatan_id'] > 0) {
            $namaKecamatan = strtoupper((string) (Kecamatan::find($filters['kecamatan_id'])?->nama ?? 'SEMUA KECAMATAN'));
        }

        $labelPeriode = 'SEMUA PERIODE';
        if ($filters['jenis'] === 'tanggal' && $filters['tgl_awal'] !== '' && $filters['tgl_akhir'] !== '') {
            $labelPeriode = strtoupper(
                Pekerja::formatTanggalIndo(Carbon::parse($filters['tgl_awal']))
                . ' S/D '
                . Pekerja::formatTanggalIndo(Carbon::parse($filters['tgl_akhir']))
            );
        } elseif ($filters['jenis'] === 'bulan' && $filters['bulan'] !== '') {
            $parts = explode('-', $filters['bulan']);
            if (count($parts) === 2) {
                $labelPeriode = strtoupper(Carbon::createFromDate((int) $parts[0], (int) $parts[1], 1)->translatedFormat('F Y'));
            }
        }

        $labelJurusan = 'SEMUA';
        if ($filters['jurusan_ids'] !== []) {
            $names = Jurusan::query()->whereIn('id', $filters['jurusan_ids'])->pluck('nama')->all();
            if ($names !== []) {
                $labelJurusan = strtoupper(implode(', ', $names));
            }
        }

        $sheetData = [
            ['<b>LAPORAN DATA PENCARI KERJA - SIAP-AK1 DISNAKERTRANS KOTABARU</b>'],
            ['PERIODE: ' . $labelPeriode],
            [
                'Kecamatan: ' . $namaKecamatan,
                'Pendidikan: ' . ($filters['pendidikan'] === [] ? 'SEMUA' : implode(', ', $filters['pendidikan'])),
                'Jurusan: ' . $labelJurusan,
                'Jenis Kelamin: ' . ($filters['jk'] === '' ? 'SEMUA' : strtoupper($filters['jk'])),
            ],
            [],
            [
                '<b>No</b>', '<b>Nomor Pendaftaran</b>', '<b>NIK</b>', '<b>Nama Lengkap</b>',
                '<b>Tempat Lahir</b>', '<b>Tanggal Lahir</b>', '<b>Umur</b>', '<b>Jenis Kelamin</b>',
                '<b>Status</b>', '<b>Agama</b>', '<b>Kecamatan</b>', '<b>Kelurahan</b>', '<b>Desa</b>',
                '<b>Alamat</b>', '<b>Pendidikan</b>', '<b>Jurusan</b>', '<b>Tahun Lulus</b>',
                '<b>Keterampilan 1</b>', '<b>Keterampilan 2</b>', '<b>Keterampilan 3</b>',
                '<b>Telpon</b>', '<b>Penempatan</b>', '<b>Jabatan</b>',
            ],
        ];

        $no = 1;
        foreach ($rows as $row) {
            $sheetData[] = [
                $no++,
                $this->safeExcelCell($row->nomor),
                "\0" . $this->safeExcelCell($row->nik),
                $this->safeExcelCell(strtoupper((string) $row->nama)),
                $this->safeExcelCell($row->tempat),
                Pekerja::formatTanggalIndo($row->tanggal_lahir_carbon),
                $row->umur ?? '-',
                $this->safeExcelCell($row->jk),
                $this->safeExcelCell($row->status),
                $this->safeExcelCell($row->agama),
                $this->safeExcelCell($row->kecamatan?->nama),
                $this->safeExcelCell($row->kelurahan?->nama),
                $this->safeExcelCell($row->desa?->nama),
                $this->safeExcelCell($row->alamat),
                $this->safeExcelCell($row->pendidikan),
                $this->safeExcelCell($row->nama_jurusan),
                $this->safeExcelCell($row->tahun_lulus),
                $this->safeExcelCell($row->keterampilan1),
                $this->safeExcelCell($row->keterampilan2),
                $this->safeExcelCell($row->keterampilan3),
                "\0" . $this->safeExcelCell($row->telpon),
                $this->safeExcelCell($row->penempatan),
                $this->safeExcelCell($row->jabatan),
            ];
        }

        $xlsx = SimpleXLSXGen::fromArray($sheetData, 'Laporan Pekerja');
        $filename = 'Laporan_Pekerja_' . now()->format('dMY') . '.xlsx';

        return response((string) $xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * @param array<int, string> $pendidikan
     * @return array<int, string>
     */
    private function distinctSkillsForColumn(string $column, array $pendidikan): array
    {
        if (! in_array($column, ['keterampilan1', 'keterampilan2', 'keterampilan3'], true)) {
            return [];
        }

        return Pekerja::query()
            ->whereIn('pendidikan', $pendidikan)
            ->whereNotNull($column)
            ->selectRaw("DISTINCT TRIM({$column}) as val")
            ->pluck('val')
            ->map(static fn (mixed $v): string => trim((string) $v))
            ->filter(static fn (string $v): bool => $v !== '' && $v !== '-')
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function extractFilters(Request $request): array
    {
        $normalizeMulti = static function (mixed $raw, bool $splitCommaString = false): array {
            if (is_array($raw)) {
                return array_values(array_filter(
                    array_map(static fn (mixed $v): string => trim((string) $v), $raw),
                    static fn (string $v): bool => $v !== '' && $v !== '-'
                ));
            }

            $str = trim((string) ($raw ?? ''));
            if ($str === '' || $str === '-') {
                return [];
            }

            if ($splitCommaString) {
                return array_values(array_filter(array_map('trim', explode(',', $str))));
            }

            return [$str];
        };

        $rawJurusanIds = $request->input('jurusan_ids', []);
        $jurusanIds = is_array($rawJurusanIds)
            ? array_values(array_filter(array_map('intval', $rawJurusanIds), static fn (int $id): bool => $id > 0))
            : [];

        $today = now()->format('Y-m-d');
        $currentMonth = now()->format('Y-m');
        $jenis = $request->string('jenis', 'tanggal')->toString() === 'bulan' ? 'bulan' : 'tanggal';

        $rawAwal = trim((string) $request->input('tgl_awal', $today));
        $rawAkhir = trim((string) $request->input('tgl_akhir', $today));
        $rawBulan = trim((string) $request->input('bulan', $currentMonth));

        $tglAwal = Pekerja::parseManualDate($rawAwal) ?? $today;
        $tglAkhir = Pekerja::parseManualDate($rawAkhir) ?? $today;

        if (preg_match('/^\d{4}-\d{2}$/', $rawBulan)) {
            $bulan = $rawBulan;
        } elseif (preg_match('/^(\d{2})-(\d{4})$/', $rawBulan, $m)) {
            $bulan = "{$m[2]}-{$m[1]}";
        } else {
            $bulan = $currentMonth;
        }

        $jk = trim($request->string('jk', '')->toString());
        if ($jk === '-') {
            $jk = '';
        }

        return [
            'jenis' => $jenis,
            'tgl_awal' => $tglAwal,
            'tgl_akhir' => $tglAkhir,
            'bulan' => $bulan,
            'kecamatan_id' => $request->integer('kecamatan_id'),
            'pendidikan' => $normalizeMulti($request->input('pendidikan', []), true),
            'jurusan_ids' => $jurusanIds,
            'jk' => $jk,
            'ket1' => $normalizeMulti($request->input('ket1', []), false),
            'ket2' => $normalizeMulti($request->input('ket2', []), false),
            'ket3' => $normalizeMulti($request->input('ket3', []), false),
            'thn_lulus' => trim($request->string('thn_lulus', '')->toString()),
            'penempatan' => trim($request->string('penempatan', '')->toString()),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return Builder<Pekerja>
     */
    private function buildQuery(array $filters): Builder
    {
        return Pekerja::query()
            ->with(['kabupaten', 'kecamatan', 'desa', 'kelurahan', 'jurusanRef'])
            ->when(
                $filters['jenis'] === 'tanggal' && $filters['tgl_awal'] !== '' && $filters['tgl_akhir'] !== '',
                fn (Builder $q) => $q->whereRaw('SUBSTR(tanggal, 1, 10) BETWEEN ? AND ?', [$filters['tgl_awal'], $filters['tgl_akhir']])
            )
            ->when(
                $filters['jenis'] === 'bulan' && $filters['bulan'] !== '',
                fn (Builder $q) => $q->where('tanggal', 'like', $filters['bulan'] . '-%')
            )
            ->when($filters['kecamatan_id'] > 0, fn (Builder $q) => $q->where('id_kecamatan', $filters['kecamatan_id']))
            ->when($filters['pendidikan'] !== [], fn (Builder $q) => $q->whereIn('pendidikan', $filters['pendidikan']))
            ->when($filters['jurusan_ids'] !== [], fn (Builder $q) => $q->whereIn('id_jurusan', $filters['jurusan_ids']))
            ->when($filters['jk'] !== '', fn (Builder $q) => $q->where('jk', $filters['jk']))
            ->when($filters['ket1'] !== [], function (Builder $q) use ($filters): void {
                $placeholders = implode(', ', array_fill(0, count($filters['ket1']), '?'));
                $q->whereRaw("TRIM(keterampilan1) IN ({$placeholders})", $filters['ket1']);
            })
            ->when($filters['ket2'] !== [], function (Builder $q) use ($filters): void {
                $placeholders = implode(', ', array_fill(0, count($filters['ket2']), '?'));
                $q->whereRaw("TRIM(keterampilan2) IN ({$placeholders})", $filters['ket2']);
            })
            ->when($filters['ket3'] !== [], function (Builder $q) use ($filters): void {
                $placeholders = implode(', ', array_fill(0, count($filters['ket3']), '?'));
                $q->whereRaw("TRIM(keterampilan3) IN ({$placeholders})", $filters['ket3']);
            })
            ->when($filters['thn_lulus'] !== '', fn (Builder $q) => $q->where('tahun_lulus', 'like', '%' . $filters['thn_lulus'] . '%'))
            ->when($filters['penempatan'] !== '', fn (Builder $q) => $q->where('penempatan', 'like', '%' . $filters['penempatan'] . '%'))
            ->orderByDesc('id');
    }

    /**
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, int|null>}
     */
    private function formatPaginatorPayload(LengthAwarePaginator $paginator): array
    {
        $rows = collect($paginator->items())->map(function (Pekerja $p): array {
            return [
                'id' => $p->id,
                'nomor' => $p->nomor ?: '-',
                'nik' => $p->nik ?: '-',
                'nama' => $p->nama ?: '-',
                'ttl' => $p->ttl ?: '-',
                'pendidikan' => $p->pendidikan ?: '-',
                'nama_jurusan' => $p->nama_jurusan ?: '-',
                'nama_kabupaten' => $p->kabupaten?->nama ?: '-',
                'nama_kecamatan' => $p->kecamatan?->nama ?: '-',
                'nama_kelurahan' => $p->kelurahan?->nama ?: '-',
                'nama_desa' => $p->desa?->nama ?: '-',
                'alamat' => $p->alamat ?: '-',
                'cetak_url' => route('pekerja.cetak-kartu', $p),
            ];
        })->values()->all();

        return [
            'data' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }

    private function safeExcelCell(?string $val): string
    {
        $str = (string) ($val ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'" . $str;
        }

        return $str;
    }
}
