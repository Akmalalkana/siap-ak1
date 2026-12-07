@extends('layouts.app')

@section('title', 'Ganti Password')
@section('page_title', 'Ganti Password')
@section('page_subtitle', 'Perbarui kata sandi akun Anda secara berkala')

@section('content')
<div class="max-w-xl mx-auto bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70">
        <h2 class="text-base font-bold text-slate-900">Keamanan Akun</h2>
        <p class="text-xs text-slate-500">Password baru minimal 8 karakter.</p>
    </div>

    <form method="POST" action="{{ route('profile.password.update') }}" class="p-6 space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="current_password" class="block text-sm font-semibold text-slate-700 mb-1">Password Lama</label>
            <input id="current_password" name="current_password" type="password" required
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none">
            @error('current_password') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">Password Baru</label>
            <input id="password" name="password" type="password" required minlength="8"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none">
            @error('password') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1">Konfirmasi Password Baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none">
        </div>

        <div class="pt-2 flex justify-end gap-2">
            <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs cursor-pointer">
                Simpan Password
            </button>
        </div>
    </form>
</div>
@endsection
