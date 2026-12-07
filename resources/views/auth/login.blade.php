@extends('layouts.guest')

@section('title', 'Login')

@section('content')
<div class="min-h-full flex items-center justify-center bg-gradient-to-br from-blue-950 via-blue-900 to-slate-900 p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden border border-white/10">
        <div class="bg-gradient-to-r from-blue-900 to-blue-700 px-8 py-7 text-center text-white">
            <img src="{{ asset('img/logo.png') }}" alt="Logo Kotabaru" class="h-16 w-16 mx-auto mb-3 object-contain drop-shadow-md">
            <h1 class="text-xl font-extrabold tracking-wide">SIAP-AK1</h1>
            <p class="text-xs text-blue-100 mt-1">Sistem Aplikasi Pelayanan Kartu AK/I<br>Disnakertrans Kabupaten Kotabaru</p>
        </div>

        <div class="p-8">
            @if (session('status'))
                <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.authenticate') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="username" class="block text-sm font-semibold text-slate-700 mb-1.5">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username"
                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none"
                           placeholder="Masukkan username">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none"
                           placeholder="Masukkan password">
                </div>

                <div class="flex items-center justify-between text-xs text-slate-600">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Ingat saya</span>
                    </label>
                    <span>Keamanan Rate-Limited</span>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold py-2.5 px-4 text-sm shadow-sm transition cursor-pointer">
                    Masuk ke Sistem
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
