@extends('layouts.app')

@section('title', 'Backup Database')
@section('page_title', 'Backup Database')
@section('page_subtitle', 'Unduh salinan cadangan struktur dan data SIAP-AK1 dalam format SQL')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl bg-gradient-to-r from-blue-900 to-blue-700 p-6 sm:p-7 text-white shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-5">
        <div class="max-w-2xl">
            <span class="inline-flex rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-wider">Perlindungan &amp; Keamanan Data</span>
            <h2 class="mt-2.5 text-xl font-extrabold">Cadangkan Seluruh Database Aplikasi</h2>
            <p class="mt-1.5 text-sm text-blue-100 leading-relaxed">
                Mengekspor seluruh struktur tabel dan baris data ke dalam berkas <code>.sql</code> standar secara <em>streaming</em> untuk pemulihan kapan saja.
            </p>
        </div>
        <form method="POST" action="{{ route('backup.download') }}">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-white text-blue-900 hover:bg-blue-50 px-5 py-3 text-sm font-extrabold shadow-md transition cursor-pointer">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Download Database (.SQL)
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Database Aktif</div>
            <div class="mt-1 text-lg font-extrabold text-slate-900 break-all">{{ $summary['db_name'] }}</div>
            <div class="mt-1 text-xs font-semibold text-emerald-600">Status: Terkoneksi</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Total Tabel Fisik</div>
            <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ number_format($summary['total_tables']) }}</div>
            <div class="mt-1 text-xs text-slate-500">Tabel aktif</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Total Rekor Data</div>
            <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ number_format($summary['total_records']) }}</div>
            <div class="mt-1 text-xs text-slate-500">Baris tersimpan</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/70 font-bold text-sm text-slate-800">Rincian Tabel Database</div>
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3">Nama Tabel</th>
                    <th class="px-5 py-3">Deskripsi</th>
                    <th class="px-5 py-3 text-right">Jumlah Baris</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($summary['tables'] as $t)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3 font-mono text-xs font-bold text-slate-800">{{ $t['name'] }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $t['desc'] }}</td>
                        <td class="px-5 py-3 text-right font-semibold text-slate-900">{{ number_format($t['rows']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
