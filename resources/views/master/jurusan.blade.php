@extends('layouts.app')

@section('title', 'Master Jurusan')
@section('page_title', 'Master Jurusan')
@section('page_subtitle', 'Kelola daftar jurusan pendidikan berdasarkan jenjang pendidikan')

@section('content')
<div x-data="{ modalOpen: false, isEdit: false, form: { id: null, pendidikan: 'SMA', nama: '', ket: '' }, openAdd() { this.isEdit = false; this.form = { id: null, pendidikan: '{{ $pendidikan ?: 'SMA' }}', nama: '', ket: '' }; this.modalOpen = true; }, openEdit(item) { this.isEdit = true; this.form = { id: item.id, pendidikan: item.pendidikan, nama: item.nama, ket: item.ket || '' }; this.modalOpen = true; } }" class="space-y-5">
    @if ($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
        <form method="GET" class="flex flex-wrap gap-2 w-full sm:w-auto">
            <select name="pendidikan" class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                <option value="">Semua Pendidikan</option>
                @foreach (\App\Models\Pekerja::PENDIDIKAN_OPTIONS as $pend)
                    <option value="{{ $pend }}" @selected($pendidikan === $pend)>{{ $pend }}</option>
                @endforeach
            </select>
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama jurusan..." class="w-full sm:w-64 rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            <button type="submit" class="rounded-xl bg-slate-900 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Filter</button>
            @if ($pendidikan !== '' || $search !== '')
                <a href="{{ route('jurusan.index') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </form>
        <button type="button" @click="openAdd()" class="rounded-xl bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">+ Tambah Jurusan</button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 w-12 text-center">No</th>
                    <th class="px-4 py-3 w-32 text-center">Pendidikan</th>
                    <th class="px-4 py-3">Nama Jurusan</th>
                    <th class="px-4 py-3">Keterangan</th>
                    <th class="px-4 py-3 text-center w-36">Jumlah Pekerja</th>
                    <th class="px-4 py-3 text-center w-36">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $i => $item)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 text-center text-slate-500">{{ $items->firstItem() + $i }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex rounded-lg bg-blue-50 text-blue-700 px-2.5 py-0.5 text-xs font-bold">{{ $item->pendidikan }}</span>
                        </td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $item->nama }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $item->ket ?: '-' }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ number_format($item->pekerjas_count, 0, ',', '.') }}</span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="inline-flex gap-1.5">
                                <button type="button" @click="openEdit(@js($item))" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100 cursor-pointer">Edit</button>
                                <form method="POST" action="{{ route('jurusan.destroy', $item) }}" @submit.prevent="window.siapConfirmForm($el, 'Hapus jurusan {{ addslashes($item->nama) }} ({{ addslashes($item->pendidikan) }})?', 'Hapus Jurusan')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data jurusan untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($items->hasPages()) <div class="px-4 py-3 border-t border-slate-100">{{ $items->links() }}</div> @endif
    </div>

    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center bg-slate-50">
                <h3 class="text-sm font-bold text-slate-900" x-text="isEdit ? 'Edit Jurusan' : 'Tambah Jurusan'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 font-bold text-lg cursor-pointer">&times;</button>
            </div>
            <form method="POST" :action="isEdit ? `{{ url('/jurusan') }}/${form.id}` : '{{ route('jurusan.store') }}'" class="p-5 space-y-4">
                @csrf
                <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pendidikan *</label>
                    <select name="pendidikan" x-model="form.pendidikan" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Models\Pekerja::PENDIDIKAN_OPTIONS as $pend)
                            <option value="{{ $pend }}">{{ $pend }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Jurusan *</label>
                    <input type="text" name="nama" x-model="form.nama" required maxlength="170" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" placeholder="cth: TEKNIK PENGELASAN">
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
