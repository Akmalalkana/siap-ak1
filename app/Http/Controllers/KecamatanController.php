<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KecamatanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search', '')->toString());
        $items = Kecamatan::query()
            ->with('kabupaten')
            ->when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%"))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $kabupatens = Kabupaten::query()->orderBy('nama')->get();

        return view('master.kecamatan', compact('items', 'kabupatens', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_kabupaten' => ['required', 'exists:kabupaten,id'],
            'nama' => ['required', 'string', 'max:255'],
            'ket' => ['nullable', 'string', 'max:255'],
        ]);

        $created = Kecamatan::create($validated);
        AuditLog::record('create', 'kecamatan', $created->id, "Menambahkan kecamatan: {$created->nama}");

        return back()->with('status', 'Data kecamatan berhasil ditambahkan.');
    }

    public function update(Request $request, Kecamatan $kecamatan): RedirectResponse
    {
        $validated = $request->validate([
            'id_kabupaten' => ['required', 'exists:kabupaten,id'],
            'nama' => ['required', 'string', 'max:255'],
            'ket' => ['nullable', 'string', 'max:255'],
        ]);

        $kecamatan->update($validated);
        AuditLog::record('update', 'kecamatan', $kecamatan->id, "Memperbarui kecamatan: {$kecamatan->nama}");

        return back()->with('status', 'Data kecamatan berhasil diperbarui.');
    }

    public function destroy(Kecamatan $kecamatan): RedirectResponse
    {
        if ($kecamatan->desas()->exists() || $kecamatan->kelurahans()->exists()) {
            return back()->with('error', 'Kecamatan tidak dapat dihapus karena masih memiliki data desa/kelurahan.');
        }

        $deletedId = $kecamatan->id;
        $detail = "Menghapus kecamatan: {$kecamatan->nama}";
        $kecamatan->delete();
        AuditLog::record('delete', 'kecamatan', $deletedId, $detail);

        return back()->with('status', 'Data kecamatan berhasil dihapus.');
    }
}
