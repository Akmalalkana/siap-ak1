<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DesaController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search', '')->toString());
        $items = Desa::query()
            ->with(['kabupaten', 'kecamatan'])
            ->when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%"))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $kabupatens = Kabupaten::query()->orderBy('nama')->get();
        $kecamatans = Kecamatan::query()->orderBy('nama')->get();

        return view('master.desa', compact('items', 'kabupatens', 'kecamatans', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_kabupaten' => ['required', 'exists:kabupaten,id'],
            'id_kecamatan' => ['required', 'exists:kecamatan,id'],
            'nama' => ['required', 'string', 'max:255'],
            'ket' => ['nullable', 'string', 'max:255'],
        ]);

        $created = Desa::create($validated);
        AuditLog::record('create', 'desa', $created->id, "Menambahkan desa: {$created->nama}");

        return back()->with('status', 'Data desa berhasil ditambahkan.');
    }

    public function update(Request $request, Desa $desa): RedirectResponse
    {
        $validated = $request->validate([
            'id_kabupaten' => ['required', 'exists:kabupaten,id'],
            'id_kecamatan' => ['required', 'exists:kecamatan,id'],
            'nama' => ['required', 'string', 'max:255'],
            'ket' => ['nullable', 'string', 'max:255'],
        ]);

        $desa->update($validated);
        AuditLog::record('update', 'desa', $desa->id, "Memperbarui desa: {$desa->nama}");

        return back()->with('status', 'Data desa berhasil diperbarui.');
    }

    public function destroy(Desa $desa): RedirectResponse
    {
        $deletedId = $desa->id;
        $detail = "Menghapus desa: {$desa->nama}";
        $desa->delete();
        AuditLog::record('delete', 'desa', $deletedId, $detail);

        return back()->with('status', 'Data desa berhasil dihapus.');
    }
}
