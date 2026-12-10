@extends('layouts.app')

@section('title', 'Kelola User')
@section('page_title', 'Kelola User')
@section('page_subtitle', 'Manajemen akun Administrator dan Pegawai SIAP-AK1')

@section('content')
<div x-data="{ modalOpen: false, isEdit: false, showPassword: false, form: { id: null, nama: '', jabatan: '', status: 2, username: '', password: '' }, openAdd() { this.isEdit = false; this.showPassword = false; this.form = { id: null, nama: '', jabatan: '', status: 2, username: '', password: '' }; this.modalOpen = true; }, openEdit(item) { this.isEdit = true; this.showPassword = false; this.form = { id: item.id, nama: item.nama, jabatan: item.jabatan || '', status: item.status, username: item.username, password: '' }; this.modalOpen = true; } }" class="space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
        <form method="GET" class="flex gap-2 w-full sm:w-80">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau username..." class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            <button type="submit" class="rounded-xl bg-slate-900 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Cari</button>
        </form>
        <button type="button" @click="openAdd()" class="rounded-xl bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">+ Tambah User</button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3 w-12 text-center">No</th>
                    <th class="px-4 py-3">Nama Lengkap</th>
                    <th class="px-4 py-3">Username</th>
                    <th class="px-4 py-3">Jabatan</th>
                    <th class="px-4 py-3 text-center">Hak Akses</th>
                    <th class="px-4 py-3 text-center w-36">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $i => $u)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 text-center text-slate-500">{{ $users->firstItem() + $i }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $u->nama }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $u->username }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $u->jabatan ?: '-' }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $u->isAdmin() ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-700' }}">
                                {{ $u->roleLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="inline-flex gap-1.5">
                                <button type="button" @click="openEdit(@js(['id' => $u->id, 'nama' => $u->nama, 'jabatan' => $u->jabatan, 'status' => $u->status->value, 'username' => $u->username]))" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100 cursor-pointer">Edit</button>
                                @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('users.destroy', $u) }}" @submit.prevent="window.siapConfirmForm($el, 'Hapus akun pengguna {{ addslashes($u->nama) }} ({{ addslashes($u->username) }})?', 'Hapus Pengguna')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 cursor-pointer">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($users->hasPages()) <div class="px-4 py-3 border-t border-slate-100">{{ $users->links() }}</div> @endif
    </div>

    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center bg-slate-50">
                <h3 class="text-sm font-bold text-slate-900" x-text="isEdit ? 'Edit User' : 'Tambah User'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 font-bold text-lg cursor-pointer">&times;</button>
            </div>
            <form method="POST" :action="isEdit ? `{{ url('/admin/users') }}/${form.id}` : '{{ route('users.store') }}'" class="p-5 space-y-4">
                @csrf
                <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="nama" x-model="form.nama" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan</label>
                    <input type="text" name="jabatan" x-model="form.jabatan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Hak Akses *</label>
                    <select name="status" x-model="form.status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="1">Administrator</option>
                        <option value="2">Pegawai</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Username *</label>
                    <input type="text" name="username" x-model="form.username" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" x-text="isEdit ? 'Password Baru (Kosongkan jika tidak diubah)' : 'Password * (Min. 6 karakter)'"></label>
                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'" name="password" x-model="form.password" :required="!isEdit" minlength="6" class="w-full rounded-xl border border-slate-300 pl-3 pr-10 py-2 text-sm focus:border-blue-600 focus:outline-none">
                        <button type="button" @click="showPassword = !showPassword" :title="showPassword ? 'Sembunyikan password' : 'Lihat password'" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 cursor-pointer">
                            <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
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
