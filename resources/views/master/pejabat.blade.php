@extends('layouts.app')

@section('title', 'Data Pejabat')
@section('page_title', 'Data Pejabat')
@section('page_subtitle', 'Kelola pejabat pengesah kartu pendaftaran AK/I')

@section('content')
<div x-data="{ modalOpen: false, isEdit: false, form: { id: null, nip: '', nama: '', jabatan: '', status: 1 }, openAdd() { this.isEdit = false; this.form = { id: null, nip: '', nama: '', jabatan: '', status: 1 }; this.modalOpen = true; }, openEdit(item) { this.isEdit = true; this.form = { id: item.id, nip: item.nip, nama: item.nama, jabatan: item.jabatan, status: Number(item.status) === 1 ? 1 : 0 }; this.modalOpen = true; } }" class="space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
        <form method="GET" class="flex gap-2 w-full sm:w-80">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau NIP..." class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            <button type="submit" class="rounded-xl bg-slate-900 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Cari</button>
        </form>
        <button type="button" @click="openAdd()" class="rounded-xl bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">+ Tambah Pejabat</button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 w-12 text-center">No</th>
                    <th class="px-4 py-3">NIP</th>
                    <th class="px-4 py-3">Nama Pejabat</th>
                    <th class="px-4 py-3">Jabatan</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-center w-36">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $i => $item)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 text-center text-slate-500">{{ $items->firstItem() + $i }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $item->nip }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $item->nama }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $item->jabatan }}</td>
                        <td class="px-4 py-3 text-center">
                            @if ($item->is_active)
                                <span class="inline-flex rounded-full bg-emerald-50 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Aktif</span>
                            @else
                                <span class="inline-flex rounded-full bg-slate-100 text-slate-600 px-2.5 py-0.5 text-xs font-semibold">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="inline-flex gap-1.5">
                                <button type="button" @click="openEdit(@js($item))" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100 cursor-pointer">Edit</button>
                                <form method="POST" action="{{ route('pejabat.destroy', $item) }}" @submit.prevent="window.siapConfirmForm($el, 'Hapus data pejabat {{ addslashes($item->nama) }}?', 'Hapus Pejabat')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data pejabat.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($items->hasPages()) <div class="px-4 py-3 border-t border-slate-100">{{ $items->links() }}</div> @endif
    </div>

    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center bg-slate-50">
                <h3 class="text-sm font-bold text-slate-900" x-text="isEdit ? 'Edit Pejabat' : 'Tambah Pejabat'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 font-bold text-lg cursor-pointer">&times;</button>
            </div>
            <form method="POST" :action="isEdit ? `{{ url('/pejabat') }}/${form.id}` : '{{ route('pejabat.store') }}'" class="p-5 space-y-4">
                @csrf
                <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NIP *</label>
                    <input type="text" name="nip" x-model="form.nip" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pejabat *</label>
                    <input type="text" name="nama" x-model="form.nama" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan *</label>
                    <input type="text" name="jabatan" x-model="form.jabatan" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                    <select name="status" x-model="form.status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
