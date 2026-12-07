@extends('layouts.app')

@section('title', 'Beranda')
@section('page_title', 'Beranda Eksekutif')
@section('page_subtitle', 'Ringkasan data pelayanan Kartu AK/I Kabupaten Kotabaru')

@section('content')
<div class="space-y-6">
    {{-- Hero Banner --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-900 via-blue-800 to-indigo-800 p-6 sm:p-8 text-white shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-wider">
                    {{ auth()->user()->roleLabel() }} Panel
                </span>
                <h2 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight">
                    Selamat Datang, {{ auth()->user()->nama }}!
                </h2>
                <p class="mt-2 text-sm text-blue-100 leading-relaxed">
                    SIAP-AK1 (Sistem Aplikasi Pelayanan Kartu AK/I) — Dinas Ketenagakerjaan dan Transmigrasi Kabupaten Kotabaru.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('pekerja.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white text-blue-900 px-4 py-2.5 text-sm font-bold shadow-xs hover:bg-blue-50 transition">
                        Kelola Data Pencari Kerja
                    </a>
                    <a href="{{ route('laporan.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/15 text-white border border-white/25 px-4 py-2.5 text-sm font-semibold hover:bg-white/25 transition">
                        Laporan &amp; Ekspor Excel
                    </a>
                </div>
            </div>
            <div class="hidden md:block shrink-0">
                <img src="{{ asset('img/logo.png') }}" alt="Kotabaru" class="h-28 w-28 object-contain drop-shadow-lg opacity-95">
            </div>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex items-center gap-4">
            <div class="h-12 w-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900">{{ number_format($totalPekerja, 0, ',', '.') }}</div>
                <div class="text-xs font-medium text-slate-500">Total Pencari Kerja</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex items-center gap-4">
            <div class="h-12 w-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900">{{ number_format($totalLaki, 0, ',', '.') }}</div>
                <div class="text-xs font-medium text-slate-500">Pekerja Laki-laki</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex items-center gap-4">
            <div class="h-12 w-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900">{{ number_format($totalPerempuan, 0, ',', '.') }}</div>
                <div class="text-xs font-medium text-slate-500">Pekerja Perempuan</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex items-center gap-4">
            <div class="h-12 w-12 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900">{{ number_format($totalKecamatan, 0, ',', '.') }}</div>
                <div class="text-xs font-medium text-slate-500">Kecamatan ({{ number_format($totalDesaKelurahan, 0, ',', '.') }} Desa/Kel)</div>
            </div>
        </div>
    </div>

    {{-- Quick Access & Recent Registrations --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Pendaftar Terbaru</h3>
                <a href="{{ route('pekerja.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat semua &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3">Nomor AK/I</th>
                            <th class="px-5 py-3">Nama &amp; NIK</th>
                            <th class="px-5 py-3">Kecamatan</th>
                            <th class="px-5 py-3">Pendidikan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentPekerjas as $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-mono text-xs font-semibold text-blue-700">{{ $item->nomor }}</td>
                                <td class="px-5 py-3">
                                    <div class="font-semibold text-slate-900">{{ $item->nama }}</div>
                                    <div class="text-xs text-slate-500">{{ $item->nik }}</div>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->kecamatan?->nama ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $item->pendidikan ?? '-' }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-slate-400 text-sm">Belum ada data pendaftar pencari kerja.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
            <div class="text-center">
                <img src="{{ asset('img/logo.png') }}" alt="Kotabaru" class="h-16 w-16 mx-auto object-contain mb-2">
                <h4 class="text-sm font-extrabold text-slate-900">KABUPATEN KOTABARU</h4>
                <p class="text-xs text-slate-500">Disnakertrans Prov. Kalimantan Selatan</p>
            </div>
            <dl class="border-t border-slate-100 pt-4 space-y-2.5 text-xs">
                <div class="flex justify-between">
                    <dt class="text-slate-500">Aplikasi</dt>
                    <dd class="font-bold text-slate-800">SIAP-AK1</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Layanan</dt>
                    <dd class="font-bold text-blue-700">Kartu Pencari Kerja (AK/I)</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Instansi</dt>
                    <dd class="font-bold text-slate-800">Disnakertrans Kotabaru</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Status Layanan</dt>
                    <dd class="inline-flex items-center gap-1.5 font-bold text-emerald-600">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Aktif / Online
                    </dd>
                </div>
            </dl>
        </div>
    </div>
</div>
@endsection
