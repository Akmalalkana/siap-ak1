<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Kabupaten;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KabupatenController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search', '')->toString());
        $items = Kabupaten::query()
            ->when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%"))
            ->withCount('kecamatans')
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('master.kabupaten', compact('items', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'ket' => ['nullable', 'string', 'max:500'],
        ]);

        $created = Kabupaten::create($validated);
        AuditLog::record('create', 'kabupaten', $created->id, "Menambahkan kabupaten: {$created->nama}");

        return back()->with('status', 'Data kabupaten berhasil ditambahkan.');
    }

    public function update(Request $request, Kabupaten $kabupaten): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'ket' => ['nullable', 'string', 'max:500'],
        ]);

        $kabupaten->update($validated);
        AuditLog::record('update', 'kabupaten', $kabupaten->id, "Memperbarui kabupaten: {$kabupaten->nama}");

        return back()->with('status', 'Data kabupaten berhasil diperbarui.');
    }

    public function destroy(Kabupaten $kabupaten): RedirectResponse
    {
        if ($kabupaten->kecamatans()->exists()) {
            return back()->with('error', 'Kabupaten tidak dapat dihapus karena masih memiliki data kecamatan.');
        }

        $deletedId = $kabupaten->id;
        $detail = "Menghapus kabupaten: {$kabupaten->nama}";
        $kabupaten->delete();
        AuditLog::record('delete', 'kabupaten', $deletedId, $detail);

        return back()->with('status', 'Data kabupaten berhasil dihapus.');
    }
}
