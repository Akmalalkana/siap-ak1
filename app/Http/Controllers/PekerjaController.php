<?php

namespace App\Http\Controllers;

use App\Http\Requests\PekerjaRequest;
use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\Jurusan;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\Pekerja;
use App\Services\NomorPendaftaranService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PekerjaController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request): View
    {
        [$jenisFilter, $isiFilter, $search] = $this->resolveFilterParams($request);
        $paginator = $this->paginateFiltered($jenisFilter, $isiFilter, $search, 1);
        $initialPayload = $this->formatPaginatorPayload($paginator);

        $kabupatens = Kabupaten::query()->orderBy('nama')->get(['id', 'nama']);
        $allKecamatans = Kecamatan::query()->orderBy('nama')->get(['id', 'id_kabupaten', 'nama']);
        $allDesas = Desa::query()->orderBy('nama')->get(['id', 'id_kecamatan', 'nama']);
        $allKelurahans = Kelurahan::query()->orderBy('nama')->get(['id', 'id_kecamatan', 'nama']);
        $allJurusans = Jurusan::query()->orderBy('nama')->get(['id', 'pendidikan', 'nama']);

        return view('pekerja.index', compact(
            'initialPayload',
            'kabupatens',
            'allKecamatans',
            'allDesas',
            'allKelurahans',
            'allJurusans',
            'jenisFilter',
            'isiFilter',
            'search',
        ));
    }

    public function filter(Request $request): JsonResponse
    {
        [$jenisFilter, $isiFilter, $search] = $this->resolveFilterParams($request);
        $page = max(1, $request->integer('page', 1));

        $paginator = $this->paginateFiltered($jenisFilter, $isiFilter, $search, $page);

        return response()->json($this->formatPaginatorPayload($paginator));
    }

    public function detail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer', 'exists:pekerja,id'],
        ]);

        $pekerja = Pekerja::findOrFail($validated['id']);

        return $this->show($pekerja);
    }

    public function show(Pekerja $pekerja): JsonResponse
    {
        $pekerja->load(['kabupaten', 'kecamatan', 'kelurahan', 'desa', 'jurusanRef']);

        return response()->json([
            'id' => $pekerja->id,
            'nomor' => $pekerja->nomor,
            'nik' => $pekerja->nik,
            'nama' => $pekerja->nama,
            'telpon' => $pekerja->telpon,
            'tempat' => $pekerja->tempat,
            'tanggal_lahir' => $pekerja->tanggal_lahir_carbon?->format('d-m-Y') ?? '',
            'jenis_kelamin' => $pekerja->jk,
            'status_perkawinan' => $pekerja->status,
            'agama' => $pekerja->agama,
            'kabupaten_id' => $pekerja->id_kabupaten ? (string) $pekerja->id_kabupaten : '',
            'kecamatan_id' => $pekerja->id_kecamatan ? (string) $pekerja->id_kecamatan : '',
            'kelurahan_id' => $pekerja->id_kelurahan ? (string) $pekerja->id_kelurahan : '',
            'desa_id' => $pekerja->id_desa ? (string) $pekerja->id_desa : '',
            'nama_kabupaten' => $pekerja->kabupaten?->nama ?? '-',
            'nama_kecamatan' => $pekerja->kecamatan?->nama ?? '-',
            'nama_kelurahan' => $pekerja->kelurahan?->nama ?? '-',
            'nama_desa' => $pekerja->desa?->nama ?? '-',
            'alamat' => $pekerja->alamat,
            'pendidikan' => $pekerja->pendidikan,
            'id_jurusan' => $pekerja->id_jurusan ? (string) $pekerja->id_jurusan : '',
            'nama_jurusan' => $pekerja->nama_jurusan ?: '-',
            'jurusan' => $pekerja->nama_jurusan ?: '-',
            'tahun_lulus' => $pekerja->tahun_lulus,
            'keterampilan1' => $pekerja->keterampilan1,
            'keterampilan2' => $pekerja->keterampilan2,
            'keterampilan3' => $pekerja->keterampilan3,
            'penempatan' => $pekerja->penempatan,
            'jabatan' => $pekerja->jabatan,
        ]);
    }

    public function simpan(PekerjaRequest $request, NomorPendaftaranService $nomorService): JsonResponse
    {
        $id = $request->integer('id');

        if ($id > 0) {
            $pekerja = Pekerja::findOrFail($id);
            $pekerja->update($this->mapToLegacyColumns($request->validated()));

            AuditLog::record('update', 'pekerja', $pekerja->id, "Memperbarui data pekerja: {$pekerja->nama} (NIK: {$pekerja->nik})");

            return response()->json([
                'message' => 'Data pencari kerja berhasil diperbarui.',
                'data' => $pekerja,
            ]);
        }

        $pekerja = $this->createPekerja($request->validated(), $nomorService);

        AuditLog::record('create', 'pekerja', $pekerja->id, "Menambahkan pekerja: {$pekerja->nama} (No: {$pekerja->nomor}, NIK: {$pekerja->nik})");

        return response()->json([
            'message' => 'Data pencari kerja berhasil disimpan.',
            'data' => $pekerja,
        ], 201);
    }

    public function store(PekerjaRequest $request, NomorPendaftaranService $nomorService): JsonResponse|RedirectResponse
    {
        $pekerja = $this->createPekerja($request->validated(), $nomorService);

        AuditLog::record('create', 'pekerja', $pekerja->id, "Menambahkan pekerja: {$pekerja->nama} (No: {$pekerja->nomor}, NIK: {$pekerja->nik})");

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data pencari kerja berhasil disimpan.',
                'data' => $pekerja,
            ], 201);
        }

        return redirect()->route('pekerja.index')->with('status', 'Data pencari kerja berhasil disimpan.');
    }

    public function update(PekerjaRequest $request, Pekerja $pekerja): JsonResponse|RedirectResponse
    {
        $pekerja->update($this->mapToLegacyColumns($request->validated()));

        AuditLog::record('update', 'pekerja', $pekerja->id, "Memperbarui data pekerja: {$pekerja->nama} (NIK: {$pekerja->nik})");

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data pencari kerja berhasil diperbarui.',
                'data' => $pekerja,
            ]);
        }

        return redirect()->route('pekerja.index')->with('status', 'Data pencari kerja berhasil diperbarui.');
    }

    public function hapus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer', 'exists:pekerja,id'],
        ]);

        $pekerja = Pekerja::findOrFail($validated['id']);
        $deletedId = $pekerja->id;
        $detail = "Menghapus pekerja: {$pekerja->nama} (No: {$pekerja->nomor}, NIK: {$pekerja->nik})";
        $pekerja->delete();

        AuditLog::record('delete', 'pekerja', $deletedId, $detail);

        return response()->json(['message' => 'Data pencari kerja berhasil dihapus.']);
    }

    public function destroy(Request $request, Pekerja $pekerja): JsonResponse|RedirectResponse
    {
        $deletedId = $pekerja->id;
        $detail = "Menghapus pekerja: {$pekerja->nama} (No: {$pekerja->nomor}, NIK: {$pekerja->nik})";
        $pekerja->delete();

        AuditLog::record('delete', 'pekerja', $deletedId, $detail);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Data pencari kerja berhasil dihapus.']);
        }

        return redirect()->route('pekerja.index')->with('status', 'Data pencari kerja berhasil dihapus.');
    }

    public function cetakKartu(Pekerja $pekerja): Response
    {
        $pekerja->load(['kabupaten', 'kecamatan', 'kelurahan', 'desa', 'jurusanRef']);

        AuditLog::record('cetak_pdf', 'pekerja', $pekerja->id, "Mencetak PDF Kartu AK/I: {$pekerja->nama} ({$pekerja->nomor})");

        // F4 Paper Size: 215.9mm x 330.2mm = 612pt x 936pt
        $pdf = Pdf::loadView('pdf.kartu-ak1', compact('pekerja'))
            ->setPaper([0, 0, 612, 936], 'portrait');

        $safeNik = preg_replace('/[^0-9A-Za-z_-]/', '', (string) $pekerja->nik);

        return $pdf->stream("Kartu_AK1_{$safeNik}.pdf");
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function createPekerja(array $validated, NomorPendaftaranService $nomorService): Pekerja
    {
        return DB::transaction(function () use ($validated, $nomorService): Pekerja {
            $now = now();
            $nomor = $nomorService->generate($now);

            return Pekerja::create([
                ...$this->mapToLegacyColumns($validated),
                'nomor' => $nomor,
                'tanggal' => $now->format('Y-m-d H:i:s'),
            ]);
        });
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function resolveFilterParams(Request $request): array
    {
        $jenisFilter = $request->string('jenis_filter', 'tanggal')->toString() === 'bulan' ? 'bulan' : 'tanggal';
        $rawIsi = trim($request->string('isi_filter', '')->toString());

        if ($jenisFilter === 'bulan') {
            if (preg_match('/^\d{4}-\d{2}$/', $rawIsi)) {
                $isiFilter = $rawIsi;
            } elseif (preg_match('/^(\d{2})-(\d{4})$/', $rawIsi, $m)) {
                $isiFilter = "{$m[2]}-{$m[1]}";
            } else {
                $isiFilter = now()->format('Y-m');
            }
        } else {
            $isiFilter = Pekerja::parseManualDate($rawIsi) ?? now()->format('Y-m-d');
        }

        $search = trim($request->string('search', '')->toString());

        return [$jenisFilter, $isiFilter, $search];
    }

    private function paginateFiltered(string $jenisFilter, string $isiFilter, string $search, int $page): LengthAwarePaginator
    {
        $query = Pekerja::query()
            ->with(['kabupaten', 'kecamatan', 'kelurahan', 'desa'])
            ->orderByDesc('id');

        if ($jenisFilter === 'bulan') {
            $query->where('tanggal', 'like', "{$isiFilter}-%");
        } else {
            $query->where('tanggal', 'like', "{$isiFilter}%");
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('nomor', 'like', "%{$search}%");
            });
        }

        return $query->paginate(self::PER_PAGE, ['*'], 'page', $page);
    }

    /**
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, int|null>}
     */
    private function formatPaginatorPayload(LengthAwarePaginator $paginator): array
    {
        $rows = collect($paginator->items())->map(function (Pekerja $p): array {
            return [
                'id' => $p->id,
                'nomor' => $p->nomor ?? '-',
                'nik' => $p->nik ?? '-',
                'nama' => $p->nama ?? '-',
                'tempat' => $p->tempat ?: '-',
                'tanggal_lahir_indo' => $p->tanggal_lahir_carbon?->format('d-m-Y') ?? '-',
                'ttl' => $p->ttl,
                'pendidikan' => $p->pendidikan ?: '-',
                'kabupaten' => $p->kabupaten?->nama ?? '-',
                'kecamatan' => $p->kecamatan?->nama ?? '-',
                'kelurahan' => $p->kelurahan?->nama ?? '',
                'desa' => $p->desa?->nama ?? '',
                'desa_kelurahan' => $p->kelurahan?->nama ?: ($p->desa?->nama ?: '-'),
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

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function mapToLegacyColumns(array $validated): array
    {
        $parsedTl = Pekerja::parseManualDate($validated['tanggal_lahir'] ?? null) ?? '';

        return [
            'nik' => $validated['nik'],
            'nama' => $validated['nama'],
            'telpon' => $validated['telpon'] ?? '',
            'tempat' => $validated['tempat'] ?? '',
            'tl' => $parsedTl,
            'jk' => $validated['jenis_kelamin'],
            'status' => $validated['status_perkawinan'] ?? '',
            'agama' => $validated['agama'] ?? '',
            'id_kabupaten' => (int) ($validated['kabupaten_id'] ?? 0),
            'id_kecamatan' => (int) ($validated['kecamatan_id'] ?? 0),
            'id_kelurahan' => ! empty($validated['kelurahan_id']) ? (int) $validated['kelurahan_id'] : 0,
            'id_desa' => ! empty($validated['desa_id']) ? (int) $validated['desa_id'] : 0,
            'alamat' => $validated['alamat'] ?? '',
            'pendidikan' => $validated['pendidikan'] ?? '',
            'id_jurusan' => ! empty($validated['id_jurusan']) ? (int) $validated['id_jurusan'] : null,
            'tahun_lulus' => $validated['tahun_lulus'] ?? '',
            'keterampilan1' => $validated['keterampilan1'] ?? '',
            'keterampilan2' => $validated['keterampilan2'] ?? '',
            'keterampilan3' => $validated['keterampilan3'] ?? '',
            'penempatan' => $validated['penempatan'] ?? '',
            'jabatan' => $validated['jabatan'] ?? '',
        ];
    }
}
