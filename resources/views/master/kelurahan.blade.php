@extends('layouts.app')

@section('title', 'Master Kelurahan')
@section('page_title', 'Master Kelurahan')
@section('page_subtitle', 'Kelola daftar wilayah administrasi Kelurahan')

@section('content')
<div x-data="{ modalOpen: false, isEdit: false, form: { id: null, id_kabupaten: '', id_kecamatan: '', nama: '', ket: '' }, allKec: @js($kecamatans), get filteredKec() { return this.form.id_kabupaten ? this.allKec.filter(k => String(k.id_kabupaten) === String(this.form.id_kabupaten)) : this.allKec; }, openAdd() { this.isEdit = false; this.form = { id: null, id_kabupaten: '', id_kecamatan: '', nama: '', ket: '' }; this.modalOpen = true; }, openEdit(item) { this.isEdit = true; this.form = { id: item.id, id_kabupaten: item.id_kabupaten, id_kecamatan: item.id_kecamatan, nama: item.nama, ket: item.ket || '' }; this.modalOpen = true; } }" class="space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
        <form method="GET" class="flex gap-2 w-full sm:w-80">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari kelurahan..." class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            <button type="submit" class="rounded-xl bg-slate-900 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Cari</button>
        </form>
        <button type="button" @click="openAdd()" class="rounded-xl bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">+ Tambah Kelurahan</button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 w-12 text-center">No</th>
                    <th class="px-4 py-3">Kabupaten</th>
                    <th class="px-4 py-3">Kecamatan</th>
                    <th class="px-4 py-3">Nama Kelurahan</th>
                    <th class="px-4 py-3">Keterangan</th>
                    <th class="px-4 py-3 text-center w-36">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $i => $item)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 text-center text-slate-500">{{ $items->firstItem() + $i }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $item->kabupaten?->nama ?? '-' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $item->kecamatan?->nama ?? '-' }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $item->nama }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $item->ket ?: '-' }}</td>
                        <td class="px-4 py-3 text-center">
                            <div class="inline-flex gap-1.5">
                                <button type="button" @click="openEdit(@js($item))" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100 cursor-pointer">Edit</button>
                                <form method="POST" action="{{ route('kelurahan.destroy', $item) }}" @submit.prevent="window.siapConfirmForm($el, 'Hapus data kelurahan {{ addslashes($item->nama) }}?', 'Hapus Kelurahan')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data kelurahan.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($items->hasPages()) <div class="px-4 py-3 border-t border-slate-100">{{ $items->links() }}</div> @endif
    </div>

    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center bg-slate-50">
                <h3 class="text-sm font-bold text-slate-900" x-text="isEdit ? 'Edit Kelurahan' : 'Tambah Kelurahan'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 font-bold text-lg cursor-pointer">&times;</button>
            </div>
            <form method="POST" :action="isEdit ? `{{ url('/kelurahan') }}/${form.id}` : '{{ route('kelurahan.store') }}'" class="p-5 space-y-4">
                @csrf
                <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kabupaten *</label>
                    <select name="id_kabupaten" x-model="form.id_kabupaten" @change="form.id_kecamatan = ''" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Pilih Kabupaten --</option>
                        @foreach ($kabupatens as $kab)
                            <option value="{{ $kab->id }}">{{ $kab->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kecamatan *</label>
                    <select name="id_kecamatan" x-model="form.id_kecamatan" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Pilih Kecamatan --</option>
                        <template x-for="k in filteredKec" :key="k.id">
                            <option :value="k.id" x-text="k.nama"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kelurahan *</label>
                    <input type="text" name="nama" x-model="form.nama" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan</label>
                    <textarea name="ket" x-model="form.ket" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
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
