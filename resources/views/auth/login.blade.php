@extends('layouts.guest')

@section('title', 'Login')

@section('content')
<div class="min-h-screen w-full flex items-center justify-center p-4 sm:p-6 lg:p-8"
     style="background: linear-gradient(135deg, #0b1838 0%, #102a5e 38%, #1850b5 74%, #247bff 100%);">
    <div class="w-full max-w-[850px] bg-white rounded-[20px] shadow-[0_28px_65px_-12px_rgba(5,15,40,0.58)] overflow-hidden grid grid-cols-1 md:grid-cols-2">

        {{-- Left Branding & Illustration Panel --}}
        <div class="bg-[#f6f9fd] md:border-r border-slate-200/70 px-8 py-9 md:px-10 md:py-11 flex flex-col items-center justify-between text-center">
            <div class="inline-flex items-center gap-1.5 rounded-full bg-[#eef3fb] border border-[#dce6f7] px-3.5 py-1.5 text-[10.5px] font-bold tracking-wider text-[#26539c] uppercase">
                <svg class="w-3.5 h-3.5 text-[#26539c] shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 2L4 5.5V11.5C4 16.8 7.4 21.6 12 23C16.6 21.6 20 16.8 20 11.5V5.5L12 2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M12 2V23C7.4 21.6 4 16.8 4 11.5V5.5L12 2Z" fill="currentColor"/>
                </svg>
                <span>PEMERINTAH KABUPATEN KOTABARU</span>
            </div>

            <div class="my-5 flex flex-col items-center">
                <img src="{{ asset('img/logo.png') }}"
                     alt="Logo Kabupaten Kotabaru"
                     class="h-20 w-auto object-contain drop-shadow-xs mb-4">
                <h2 class="text-[13.5px] leading-snug font-extrabold tracking-tight text-slate-800 uppercase">
                    DINAS KETENAGAKERJAAN DAN TRANSMIGRASI
                </h2>
                <p class="text-[11.5px] text-slate-500 mt-1">
                    Jl. Veteran No. 223 Kotabaru, Kalimantan Selatan
                </p>
            </div>

            <img src="{{ asset('img/svg/Analysis%20_Monochromatic.svg') }}"
                 alt="Ilustrasi Layanan SIAP-AK1"
                 class="w-52 md:w-56 h-auto object-contain select-none pointer-events-none">
        </div>

        {{-- Right Login Form Panel --}}
        <div class="bg-white px-8 py-10 md:px-11 md:py-12 flex flex-col justify-center">
            <div>
                <h1 class="text-[26px] leading-tight font-extrabold tracking-tight text-[#1d56d8]">SIAP-AK1</h1>
                <p class="text-xs text-slate-500 mt-1 mb-7">Sistem Aplikasi Pelayanan Kartu AK/I</p>
            </div>

            @if (session('status'))
                <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs font-medium text-emerald-700">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.authenticate') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">Username</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm0 2c-3.34 0-10 1.68-10 5v2h20v-2c0-3.32-6.66-5-10-5z"/>
                            </svg>
                        </span>
                        <input id="username"
                               name="username"
                               type="text"
                               value="{{ old('username') }}"
                               required
                               autofocus
                               autocomplete="username"
                               placeholder="Masukkan username"
                               class="w-full rounded-lg border border-slate-200 bg-white pl-10 pr-3.5 py-2.5 text-[13.5px] text-slate-800 placeholder:text-slate-400 focus:border-[#1d56d8] focus:ring-3 focus:ring-[#1d56d8]/15 focus:outline-none transition">
                    </div>
                </div>

                <div x-data="{ showPassword: false }">
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/>
                            </svg>
                        </span>
                        <input id="password"
                               name="password"
                               :type="showPassword ? 'text' : 'password'"
                               required
                               autocomplete="current-password"
                               placeholder="Masukkan password"
                               class="w-full rounded-lg border border-slate-200 bg-white pl-10 pr-10 py-2.5 text-[13.5px] text-slate-800 placeholder:text-slate-400 focus:border-[#1d56d8] focus:ring-3 focus:ring-[#1d56d8]/15 focus:outline-none transition">
                        <button type="button"
                                @click="showPassword = !showPassword"
                                :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 cursor-pointer">
                            <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-[#1d56d8] hover:bg-[#1747b8] active:bg-[#133b9c] text-white font-semibold py-2.5 px-4 text-[13.5px] shadow-[0_6px_18px_rgba(29,86,216,0.32)] transition cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                            <polyline points="10 17 15 12 10 7"/>
                            <line x1="15" y1="12" x2="3" y2="12"/>
                        </svg>
                        <span>Masuk ke Sistem</span>
                    </button>
                </div>
            </form>

            <p class="mt-7 text-center text-[11px] text-slate-400">
                SIAP-AK1 &copy; {{ date('Y') }} Disnakertrans Kotabaru
            </p>
        </div>

    </div>
</div>
@endsection
