<?php

namespace App\Http\Controllers;

use App\Models\Pejabat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PejabatController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search', '')->toString());
        $items = Pejabat::query()
            ->when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%")->orWhere('nip', 'like', "%{$search}%"))
            ->orderByDesc('status')
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('master.pejabat', compact('items', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:255'],
            'nama' => ['required', 'string', 'max:255'],
            'jabatan' => ['required', 'string', 'max:500'],
            'status' => ['required', 'in:0,1'],
        ]);

        Pejabat::create($validated);

        return back()->with('status', 'Data pejabat berhasil ditambahkan.');
    }

    public function update(Request $request, Pejabat $pejabat): RedirectResponse
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:255'],
            'nama' => ['required', 'string', 'max:255'],
            'jabatan' => ['required', 'string', 'max:500'],
            'status' => ['required', 'in:0,1'],
        ]);

        $pejabat->update($validated);

        return back()->with('status', 'Data pejabat berhasil diperbarui.');
    }

    public function destroy(Pejabat $pejabat): RedirectResponse
    {
        $pejabat->delete();

        return back()->with('status', 'Data pejabat berhasil dihapus.');
    }
}
