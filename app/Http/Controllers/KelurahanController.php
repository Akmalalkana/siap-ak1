<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelurahanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search', '')->toString());
        $items = Kelurahan::query()
            ->with(['kabupaten', 'kecamatan'])
            ->when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%"))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $kabupatens = Kabupaten::query()->orderBy('nama')->get();
        $kecamatans = Kecamatan::query()->orderBy('nama')->get();

        return view('master.kelurahan', compact('items', 'kabupatens', 'kecamatans', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_kabupaten' => ['required', 'exists:kabupaten,id'],
            'id_kecamatan' => ['required', 'exists:kecamatan,id'],
            'nama' => ['required', 'string', 'max:255'],
            'ket' => ['nullable', 'string', 'max:255'],
        ]);

        $created = Kelurahan::create($validated);
        AuditLog::record('create', 'kelurahan', $created->id, "Menambahkan kelurahan: {$created->nama}");

        return back()->with('status', 'Data kelurahan berhasil ditambahkan.');
    }

    public function update(Request $request, Kelurahan $kelurahan): RedirectResponse
    {
        $validated = $request->validate([
            'id_kabupaten' => ['required', 'exists:kabupaten,id'],
            'id_kecamatan' => ['required', 'exists:kecamatan,id'],
            'nama' => ['required', 'string', 'max:255'],
            'ket' => ['nullable', 'string', 'max:255'],
        ]);

        $kelurahan->update($validated);
        AuditLog::record('update', 'kelurahan', $kelurahan->id, "Memperbarui kelurahan: {$kelurahan->nama}");

        return back()->with('status', 'Data kelurahan berhasil diperbarui.');
    }

    public function destroy(Kelurahan $kelurahan): RedirectResponse
    {
        $deletedId = $kelurahan->id;
        $detail = "Menghapus kelurahan: {$kelurahan->nama}";
        $kelurahan->delete();
        AuditLog::record('delete', 'kelurahan', $deletedId, $detail);

        return back()->with('status', 'Data kelurahan berhasil dihapus.');
    }
}
