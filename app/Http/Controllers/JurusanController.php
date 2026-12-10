<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Jurusan;
use App\Models\Pekerja;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JurusanController extends Controller
{
    public function index(Request $request): View
    {
        $pendidikan = trim($request->string('pendidikan', '')->toString());
        $search = trim($request->string('search', '')->toString());

        $items = Jurusan::query()
            ->withCount('pekerjas')
            ->when($pendidikan !== '', fn ($q) => $q->where('pendidikan', $pendidikan))
            ->when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%"))
            ->orderBy('pendidikan')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('master.jurusan', compact('items', 'pendidikan', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'nama' => Jurusan::normalizeNama((string) $request->input('nama', '')),
        ]);

        $validated = $request->validate([
            'pendidikan' => ['required', Rule::in(Pekerja::PENDIDIKAN_OPTIONS)],
            'nama' => [
                'required',
                'string',
                'min:2',
                'max:170',
                'not_in:-',
                Rule::unique('jurusan', 'nama')->where('pendidikan', $request->input('pendidikan')),
            ],
            'ket' => ['nullable', 'string', 'max:255'],
        ], [
            'nama.unique' => 'Jurusan tersebut sudah terdaftar pada jenjang pendidikan ini.',
        ]);

        $created = Jurusan::create($validated);
        AuditLog::record('create', 'jurusan', $created->id, "Menambahkan jurusan: {$created->nama} ({$created->pendidikan})");

        return back()->with('status', 'Data jurusan berhasil ditambahkan.');
    }

    public function update(Request $request, Jurusan $jurusan): RedirectResponse
    {
        $request->merge([
            'nama' => Jurusan::normalizeNama((string) $request->input('nama', '')),
        ]);

        $validated = $request->validate([
            'pendidikan' => ['required', Rule::in(Pekerja::PENDIDIKAN_OPTIONS)],
            'nama' => [
                'required',
                'string',
                'min:2',
                'max:170',
                'not_in:-',
                Rule::unique('jurusan', 'nama')
                    ->where('pendidikan', $request->input('pendidikan'))
                    ->ignore($jurusan->id),
            ],
            'ket' => ['nullable', 'string', 'max:255'],
        ], [
            'nama.unique' => 'Jurusan tersebut sudah terdaftar pada jenjang pendidikan ini.',
        ]);

        $jurusan->update($validated);
        AuditLog::record('update', 'jurusan', $jurusan->id, "Memperbarui jurusan: {$jurusan->nama} ({$jurusan->pendidikan})");

        return back()->with('status', 'Data jurusan berhasil diperbarui.');
    }

    /**
     * Inline Quick-Add Jurusan from Modal Form Pekerja.
     * Concurrency-safe & idempotent: prevents duplicates when 2 staff submit simultaneously.
     */
    public function quickStore(Request $request): JsonResponse
    {
        $normalizedNama = Jurusan::normalizeNama((string) $request->input('nama', ''));
        $request->merge(['nama' => $normalizedNama]);

        $validated = $request->validate([
            'pendidikan' => ['required', Rule::in(Pekerja::PENDIDIKAN_OPTIONS)],
            'nama' => ['required', 'string', 'min:2', 'max:170', 'not_in:-'],
        ], [
            'pendidikan.required' => 'Pilih Pendidikan Terakhir terlebih dahulu.',
            'nama.required' => 'Nama jurusan wajib diisi.',
            'nama.min' => 'Nama jurusan minimal 2 karakter.',
            'nama.not_in' => 'Nama jurusan tidak valid.',
        ]);

        $pendidikan = $validated['pendidikan'];
        $nama = $validated['nama'];

        $existing = Jurusan::query()
            ->where('pendidikan', $pendidikan)
            ->whereRaw('UPPER(nama) = ?', [$nama])
            ->first();

        if ($existing) {
            return response()->json([
                'created' => false,
                'message' => "Jurusan \"{$existing->nama}\" ({$existing->pendidikan}) sudah tersedia di sistem dan otomatis dipilih.",
                'data' => [
                    'id' => $existing->id,
                    'pendidikan' => $existing->pendidikan,
                    'nama' => $existing->nama,
                ],
            ]);
        }

        try {
            $jurusan = Jurusan::create([
                'pendidikan' => $pendidikan,
                'nama' => $nama,
                'ket' => null,
            ]);
            AuditLog::record('quick_create', 'jurusan', $jurusan->id, "Quick-add jurusan: {$jurusan->nama} ({$jurusan->pendidikan})");

            return response()->json([
                'created' => true,
                'message' => "Jurusan baru \"{$jurusan->nama}\" ({$jurusan->pendidikan}) berhasil ditambahkan dan dipilih.",
                'data' => [
                    'id' => $jurusan->id,
                    'pendidikan' => $jurusan->pendidikan,
                    'nama' => $jurusan->nama,
                ],
            ], 201);
        } catch (UniqueConstraintViolationException|QueryException $e) {
            // Race-condition recovery: another user inserted the exact same (pendidikan, nama) milliseconds earlier
            $winner = Jurusan::query()
                ->where('pendidikan', $pendidikan)
                ->whereRaw('UPPER(nama) = ?', [$nama])
                ->first();

            if ($winner) {
                return response()->json([
                    'created' => false,
                    'message' => "Jurusan \"{$winner->nama}\" ({$winner->pendidikan}) baru saja didaftarkan petugas lain dan otomatis dipilih.",
                    'data' => [
                        'id' => $winner->id,
                        'pendidikan' => $winner->pendidikan,
                        'nama' => $winner->nama,
                    ],
                ]);
            }

            throw $e;
        }
    }

    public function destroy(Jurusan $jurusan): RedirectResponse
    {
        if ($jurusan->pekerjas()->exists()) {
            return back()->with('error', 'Jurusan tidak dapat dihapus karena masih digunakan oleh data pencari kerja.');
        }

        $deletedId = $jurusan->id;
        $detail = "Menghapus jurusan: {$jurusan->nama} ({$jurusan->pendidikan})";
        $jurusan->delete();
        AuditLog::record('delete', 'jurusan', $deletedId, $detail);

        return back()->with('status', 'Data jurusan berhasil dihapus.');
    }
}
