@extends('layouts.app')

@section('title', 'Riwayat Aktivitas')
@section('page_title', 'Riwayat Aktivitas')
@section('page_subtitle', 'Catatan audit aktivitas pengguna dan perubahan data sistem SIAP-AK1')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <select name="action" class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                <option value="">Semua Aksi</option>
                @foreach ($actions as $act)
                    <option value="{{ $act }}" @selected($action === $act)>{{ strtoupper($act) }}</option>
                @endforeach
            </select>
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari username, modul, rincian, atau IP..."
                   class="flex-1 min-w-[220px] sm:max-w-sm rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            <button type="submit" class="rounded-xl bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Filter</button>
            @if ($search !== '' || $action !== '')
                <a href="{{ route('audit-logs.index') }}" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <table class="w-full table-fixed text-xs text-left">
            <colgroup>
                <col class="w-[15%]">
                <col class="w-[13%]">
                <col class="w-[12%]">
                <col class="w-[13%]">
                <col class="w-[35%]">
                <col class="w-[12%]">
            </colgroup>
            <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-3 py-3">Pengguna</th>
                    <th class="px-3 py-3 text-center">Aksi</th>
                    <th class="px-3 py-3">Modul</th>
                    <th class="px-3 py-3">Rincian Aktivitas</th>
                    <th class="px-3 py-3">Alamat IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    @php
                        $badgeClass = match ($log->action) {
                            'create', 'quick_create' => 'bg-emerald-50 text-emerald-700',
                            'update', 'change_password' => 'bg-amber-50 text-amber-700',
                            'delete' => 'bg-rose-50 text-rose-700',
                            'login', 'logout' => 'bg-blue-50 text-blue-700',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 text-slate-600 font-mono text-[11px]">
                            {{ $log->created_at?->format('d-m-Y H:i:s') ?? '-' }}
                        </td>
                        <td class="px-3 py-3 font-semibold text-slate-800 break-words">
                            {{ $log->username ?: 'sistem' }}
                        </td>
                        <td class="px-3 py-3 text-center">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10.5px] font-bold uppercase {{ $badgeClass }}">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-slate-600 break-words">
                            {{ $log->entity ?: '-' }}{{ $log->entity_id ? ' #' . $log->entity_id : '' }}
                        </td>
                        <td class="px-3 py-3 text-slate-700 break-words">
                            {{ $log->detail ?: '-' }}
                        </td>
                        <td class="px-3 py-3 font-mono text-[11px] text-slate-500 break-all">
                            {{ $log->ip_address }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-400 text-sm">
                            Belum ada catatan riwayat aktivitas yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($logs->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
