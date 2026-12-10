<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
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

        $labelPeriode = 'SEMUA WAKTU';
        if ($filters['jenis'] === 'tanggal' && $filters['tgl_awal'] !== '' && $filters['tgl_akhir'] !== '') {
            $labelPeriode = strtoupper(
                Pekerja::formatTanggalIndo(Carbon::parse($filters['tgl_awal']))
                .' S/D '
                .Pekerja::formatTanggalIndo(Carbon::parse($filters['tgl_akhir']))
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

        $filterSummary = implode('   |   ', [
            'Kecamatan: '.$namaKecamatan,
            'Pendidikan: '.($filters['pendidikan'] === [] ? 'SEMUA' : implode(', ', $filters['pendidikan'])),
            'Jurusan: '.$labelJurusan,
            'Jenis Kelamin: '.($filters['jk'] === '' ? 'SEMUA' : strtoupper($filters['jk'])),
        ]);

        /** @var array<int, array{0: string, 1: string, 2: int, 3: int}> $columnSpecs */
        $columnSpecs = [
            ['No', 'center', 5, 7],
            ['Nomor Pendaftaran', 'left', 22, 26],
            ['NIK', 'left', 19, 22],
            ['Nama Lengkap', 'left', 22, 32],
            ['Tempat Lahir', 'left', 15, 24],
            ['Tanggal Lahir', 'center', 17, 20],
            ['Umur', 'center', 7, 9],
            ['Jenis Kelamin', 'center', 15, 16],
            ['Status', 'center', 14, 18],
            ['Agama', 'center', 11, 15],
            ['Kecamatan', 'left', 16, 24],
            ['Kelurahan', 'left', 15, 24],
            ['Desa', 'left', 15, 24],
            ['Alamat', 'left', 24, 38],
            ['Pendidikan', 'center', 12, 15],
            ['Jurusan', 'left', 18, 30],
            ['Tahun Lulus', 'center', 13, 15],
            ['Keterampilan 1', 'left', 18, 28],
            ['Keterampilan 2', 'left', 18, 28],
            ['Keterampilan 3', 'left', 18, 28],
            ['Telpon', 'left', 15, 19],
            ['Penempatan', 'left', 15, 24],
            ['Jabatan', 'left', 16, 26],
        ];

        $colCount = count($columnSpecs);
        $maxColLengths = array_map(
            static fn (array $spec): int => mb_strlen($spec[0]),
            $columnSpecs
        );

        $tableHeaderRow = array_map(
            fn (array $spec): string => $this->formatExcelHeaderCell($spec[0]),
            $columnSpecs
        );

        $sheetData = [
            array_pad([
                '<style height="20" font-size="12"><b><left><middle><raw>'
                .htmlspecialchars('LAPORAN DATA PENCARI KERJA - SIAP-AK1 DISNAKERTRANS KOTABARU', ENT_QUOTES, 'UTF-8')
                .'</raw></middle></left></b></style>',
            ], $colCount, null),
            array_pad([
                '<left><middle><raw>'
                .htmlspecialchars('PERIODE: '.$labelPeriode, ENT_QUOTES, 'UTF-8')
                .'</raw></middle></left>',
            ], $colCount, null),
            array_pad([
                '<left><middle><wraptext><raw>'
                .htmlspecialchars($filterSummary, ENT_QUOTES, 'UTF-8')
                .'</raw></wraptext></middle></left>',
            ], $colCount, null),
            [],
            $tableHeaderRow,
        ];

        $no = 1;
        foreach ($rows as $row) {
            $currentNo = $no++;
            $umurVal = $row->umur;

            $plainValues = [
                (string) $currentNo,
                $this->cleanExcelText($row->nomor),
                $this->cleanExcelText($row->nik),
                $this->cleanExcelText(strtoupper((string) $row->nama)),
                $this->cleanExcelText($row->tempat),
                $this->cleanExcelText(Pekerja::formatTanggalIndo($row->tanggal_lahir_carbon)),
                $umurVal !== null ? (string) $umurVal : '-',
                $this->cleanExcelText($row->jk),
                $this->cleanExcelText($row->status),
                $this->cleanExcelText($row->agama),
                $this->cleanExcelText($row->kecamatan?->nama),
                $this->cleanExcelText($row->kelurahan?->nama),
                $this->cleanExcelText($row->desa?->nama),
                $this->cleanExcelText($row->alamat),
                $this->cleanExcelText($row->pendidikan),
                $this->cleanExcelText($row->nama_jurusan),
                $this->cleanExcelText($row->tahun_lulus),
                $this->cleanExcelText($row->keterampilan1),
                $this->cleanExcelText($row->keterampilan2),
                $this->cleanExcelText($row->keterampilan3),
                $this->cleanExcelText($row->telpon),
                $this->cleanExcelText($row->penempatan),
                $this->cleanExcelText($row->jabatan),
            ];

            $formattedRow = [];
            foreach ($plainValues as $idx => $plain) {
                $maxColLengths[$idx] = max($maxColLengths[$idx], mb_strlen($plain));
                $align = $columnSpecs[$idx][1];

                if ($idx === 0) {
                    $formattedRow[] = $this->formatExcelIntCell($currentNo, $align);
                } elseif ($idx === 6 && $umurVal !== null) {
                    $formattedRow[] = $this->formatExcelIntCell((int) $umurVal, $align);
                } else {
                    $formattedRow[] = $this->formatExcelTextCell($plain, $align);
                }
            }

            $sheetData[] = $formattedRow;
        }

        $xlsx = SimpleXLSXGen::fromArray($sheetData, 'Laporan Pekerja')
            ->mergeCells('A1:W1')
            ->mergeCells('A2:W2')
            ->mergeCells('A3:W3');

        foreach ($columnSpecs as $idx => [, , $minWidth, $maxWidth]) {
            $width = max($minWidth, min($maxWidth, $maxColLengths[$idx] + 2));
            $xlsx->setColWidth($idx + 1, $width);
        }

        $filename = 'Laporan_Pekerja_'.now()->format('dMY').'.xlsx';
        AuditLog::record('export_excel', 'laporan', null, 'Mengekspor Excel Laporan Pekerja ('.count($rows).' data)');

        return response((string) $xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * @param  array<int, string>  $pendidikan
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
                return array_values(array_filter(
                    array_map('trim', explode(',', $str)),
                    static fn (string $v): bool => $v !== '' && $v !== '-'
                ));
            }

            return [$str];
        };

        $rawJurusanIds = $request->input('jurusan_ids', []);
        $jurusanIds = is_array($rawJurusanIds)
            ? array_values(array_filter(array_map('intval', $rawJurusanIds), static fn (int $id): bool => $id > 0))
            : [];

        $today = now()->format('Y-m-d');
        $currentMonth = now()->format('Y-m');
        $rawJenis = $request->string('jenis', 'tanggal')->toString();
        $jenis = in_array($rawJenis, ['tanggal', 'bulan', 'semua'], true) ? $rawJenis : 'tanggal';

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

        $normalizeSkillKeyword = static function (mixed $raw): string {
            if (is_array($raw)) {
                $first = reset($raw);
                $raw = $first === false ? '' : $first;
            }
            $str = trim((string) ($raw ?? ''));

            return $str === '-' ? '' : $str;
        };

        $semuaKeterampilan = $request->boolean('semua_keterampilan', false);

        return [
            'jenis' => $jenis,
            'tgl_awal' => $tglAwal,
            'tgl_akhir' => $tglAkhir,
            'bulan' => $bulan,
            'kecamatan_id' => $request->integer('kecamatan_id'),
            'pendidikan' => $normalizeMulti($request->input('pendidikan', []), true),
            'jurusan_ids' => $jurusanIds,
            'jk' => $jk,
            'semua_keterampilan' => $semuaKeterampilan,
            'ket1' => $semuaKeterampilan ? '' : $normalizeSkillKeyword($request->input('ket1', '')),
            'ket2' => $semuaKeterampilan ? '' : $normalizeSkillKeyword($request->input('ket2', '')),
            'ket3' => $semuaKeterampilan ? '' : $normalizeSkillKeyword($request->input('ket3', '')),
            'thn_lulus' => trim($request->string('thn_lulus', '')->toString()),
            'penempatan' => $normalizeMulti($request->input('penempatan', []), true),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Pekerja>
     */
    private function buildQuery(array $filters): Builder
    {
        $skillKeywords = array_values(array_filter([
            (string) $filters['ket1'],
            (string) $filters['ket2'],
            (string) $filters['ket3'],
        ], static fn (string $v): bool => $v !== ''));

        return Pekerja::query()
            ->with(['kabupaten', 'kecamatan', 'desa', 'kelurahan', 'jurusanRef'])
            ->when(
                $filters['jenis'] === 'tanggal' && $filters['tgl_awal'] !== '' && $filters['tgl_akhir'] !== '',
                fn (Builder $q) => $q->whereRaw('SUBSTR(tanggal, 1, 10) BETWEEN ? AND ?', [$filters['tgl_awal'], $filters['tgl_akhir']])
            )
            ->when(
                $filters['jenis'] === 'bulan' && $filters['bulan'] !== '',
                fn (Builder $q) => $q->where('tanggal', 'like', $filters['bulan'].'-%')
            )
            ->when($filters['kecamatan_id'] > 0, fn (Builder $q) => $q->where('id_kecamatan', $filters['kecamatan_id']))
            ->when($filters['pendidikan'] !== [], fn (Builder $q) => $q->whereIn('pendidikan', $filters['pendidikan']))
            ->when($filters['jurusan_ids'] !== [], fn (Builder $q) => $q->whereIn('id_jurusan', $filters['jurusan_ids']))
            ->when($filters['jk'] !== '', fn (Builder $q) => $q->where('jk', $filters['jk']))
            ->when($filters['semua_keterampilan'], function (Builder $q): void {
                $q->where(function (Builder $skillGroup): void {
                    foreach (['keterampilan1', 'keterampilan2', 'keterampilan3'] as $col) {
                        $skillGroup->orWhere(function (Builder $sub) use ($col): void {
                            $sub->whereNotNull($col)
                                ->whereRaw("TRIM({$col}) != ''")
                                ->whereRaw("TRIM({$col}) != '-'");
                        });
                    }
                });
            })
            ->when(! $filters['semua_keterampilan'] && $skillKeywords !== [], function (Builder $q) use ($skillKeywords): void {
                $q->where(function (Builder $skillGroup) use ($skillKeywords): void {
                    foreach ($skillKeywords as $keyword) {
                        $like = '%'.$keyword.'%';
                        $skillGroup->orWhere(function (Builder $sub) use ($like): void {
                            $sub->where('keterampilan1', 'like', $like)
                                ->orWhere('keterampilan2', 'like', $like)
                                ->orWhere('keterampilan3', 'like', $like);
                        });
                    }
                });
            })
            ->when($filters['thn_lulus'] !== '', fn (Builder $q) => $q->where('tahun_lulus', 'like', '%'.$filters['thn_lulus'].'%'))
            ->when($filters['penempatan'] !== [], function (Builder $q) use ($filters): void {
                $q->where(function (Builder $sub) use ($filters): void {
                    foreach ($filters['penempatan'] as $keyword) {
                        $sub->orWhere('penempatan', 'like', '%'.$keyword.'%');
                    }
                });
            })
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

    private function cleanExcelText(?string $val): string
    {
        $str = trim((string) ($val ?? ''));
        if ($str === '') {
            return '';
        }

        return (string) preg_replace('/[\r\n\t]+/', ' ', $str);
    }

    private function formatExcelHeaderCell(string $label): string
    {
        $escaped = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');

        return '<style border="thin" bgcolor="#F3F4F6" height="24"><b><center><middle><wraptext><raw>'
            .$escaped
            .'</raw></wraptext></middle></center></b></style>';
    }

    private function formatExcelTextCell(?string $val, string $align = 'left'): string
    {
        $clean = $this->cleanExcelText($val);
        $escaped = htmlspecialchars($this->safeExcelCell($clean), ENT_QUOTES, 'UTF-8');

        return '<style border="thin"><'.$align.'><middle><wraptext><raw>'
            .$escaped
            .'</raw></wraptext></middle></'.$align.'></style>';
    }

    private function formatExcelIntCell(int $val, string $align = 'center'): string
    {
        return '<style border="thin"><'.$align.'><middle><wraptext>'
            .$val
            .'</wraptext></middle></'.$align.'></style>';
    }

    private function safeExcelCell(?string $val): string
    {
        $str = (string) ($val ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }

        return $str;
    }
}
