@extends('layouts.app')

@section('title', 'Laporan Data Pekerja')
@section('page_title', 'Laporan & Rekap')
@section('page_subtitle', 'Rekapitulasi dan Export Data Pencari Kerja')

@section('content')
<div x-data="laporanManager()" x-init="init()">
    {{-- Main Box Container (Sesuai Struktur Box + Well + Table pada sipentaker/laporan.php) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        {{-- Box Header Centered --}}
        <div class="px-6 py-4 border-b border-slate-200 text-center bg-white">
            <h2 class="text-base font-extrabold tracking-wide text-slate-900 uppercase">LAPORAN DATA PEKERJA</h2>
            <p class="text-xs text-slate-500 mt-0.5">Rekapitulasi dan Export Data Pencari Kerja</p>
        </div>

        <div class="p-4 sm:p-6 space-y-5">
            {{-- Well Filter Box (5 Baris & Proporsi Kolom Identik dengan sipentaker/laporan.php) --}}
            <form @submit.prevent="applyFilter()" class="rounded-xl bg-slate-50/90 border border-slate-200 p-4 sm:p-5 space-y-3.5">
                {{-- Baris 1: Jenis Filter (col-3) | Dari Tanggal (col-2) | Sampai Tanggal (col-2) ATAU Pilih Bulan (col-2) --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-x-4 gap-y-3">
                    <div class="md:col-span-3">
                        <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Jenis Filter</label>
                        <select x-model="filter.jenis"
                                class="w-full h-[38px] rounded-lg border-[1.5px] border-slate-300 bg-white px-3 text-[13.5px] text-slate-800 focus:border-blue-600 focus:ring-3 focus:ring-blue-600/15 focus:outline-none">
                            <option value="tanggal">Per Tanggal</option>
                            <option value="bulan">Per Bulan</option>
                            <option value="semua">Semua Waktu</option>
                        </select>
                    </div>

                    <div class="md:col-span-2" x-show="filter.jenis === 'tanggal'">
                        <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Dari Tanggal</label>
                        <x-date-picker
                            name="tgl_awal_picker"
                            :value="$filters['tgl_awal']"
                            x-model="filter.tgl_awal"
                        />
                    </div>

                    <div class="md:col-span-2" x-show="filter.jenis === 'tanggal'">
                        <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Sampai Tanggal</label>
                        <x-date-picker
                            name="tgl_akhir_picker"
                            :value="$filters['tgl_akhir']"
                            x-model="filter.tgl_akhir"
                        />
                    </div>

                    <div class="md:col-span-2" x-show="filter.jenis === 'bulan'" x-cloak>
                        <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Pilih Bulan</label>
                        <x-month-picker
                            name="bulan_picker"
                            :value="$filters['bulan']"
                            x-model="filter.bulan"
                        />
                    </div>
                </div>

                {{-- Baris 2: Kecamatan (col-3, searchable + clearable) | Pendidikan (col-4, multi-select pill tags) | Jenis Kelamin (col-2) --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-x-4 gap-y-3">
                    {{-- Kecamatan Searchable Select --}}
                    <div class="md:col-span-3 relative" x-data="{ openKec: false, qKec: '' }" @click.away="openKec = false">
                        <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Kecamatan</label>
                        <div @click="openKec = !openKec"
                             class="w-full h-[38px] rounded-lg border-[1.5px] border-slate-300 bg-white px-3 text-[13.5px] flex items-center justify-between cursor-pointer select-none focus-within:border-blue-600 focus-within:ring-3 focus-within:ring-blue-600/15">
                            <span class="truncate" :class="selectedKecamatanName ? 'text-slate-800' : 'text-slate-400'"
                                  x-text="selectedKecamatanName || 'Pilih Kecamatan'"></span>
                            <div class="flex items-center gap-1 shrink-0 ml-1">
                                <button type="button" x-show="Number(filter.kecamatan_id) > 0"
                                        @click.stop="filter.kecamatan_id = '0'; qKec = ''"
                                        class="text-slate-400 hover:text-slate-700 font-bold px-1 cursor-pointer" title="Reset Kecamatan">&times;</button>
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>

                        <div x-show="openKec" x-cloak x-transition.opacity.duration.100ms
                             class="absolute left-0 right-0 z-40 mt-1 rounded-xl bg-white border border-slate-200 shadow-lg overflow-hidden">
                            <div class="p-2 border-b border-slate-100">
                                <input type="text" x-model="qKec" @click.stop placeholder="Cari kecamatan..."
                                       class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-blue-600 focus:outline-none">
                            </div>
                            <div class="max-h-48 overflow-y-auto py-1 text-[13px]">
                                <button type="button"
                                        @click="filter.kecamatan_id = '0'; openKec = false; qKec = ''"
                                        :class="Number(filter.kecamatan_id) === 0 ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-slate-100'"
                                        class="w-full text-left px-3 py-1.5 cursor-pointer">
                                    Semua Kecamatan
                                </button>
                                <template x-for="k in kecamatansList.filter(i => i.nama.toLowerCase().includes(qKec.toLowerCase()))" :key="k.id">
                                    <button type="button"
                                            @click="filter.kecamatan_id = String(k.id); openKec = false; qKec = ''"
                                            :class="String(filter.kecamatan_id) === String(k.id) ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-slate-100'"
                                            class="w-full text-left px-3 py-1.5 cursor-pointer"
                                            x-text="k.nama">
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Pendidikan Multi-Select Tag Box (col-3) --}}
                    <div class="md:col-span-3 relative" x-data="{ openPend: false, qPend: '' }" @click.away="openPend = false">
                        <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Pendidikan</label>
                        <div @click="openPend = true; $nextTick(() => $refs.pendInput?.focus())"
                             class="w-full min-h-[38px] rounded-lg border-[1.5px] border-slate-300 bg-white px-2 py-1 flex flex-wrap items-center gap-1.5 cursor-text focus-within:border-blue-600 focus-within:ring-3 focus-within:ring-blue-600/15">
                            <template x-for="p in filter.pendidikan" :key="p">
                                <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 px-2.5 py-0.5 text-xs font-semibold">
                                    <span x-text="p"></span>
                                    <button type="button" @click.stop="removePendidikan(p)" class="hover:text-blue-950 font-bold leading-none cursor-pointer">&times;</button>
                                </span>
                            </template>
                            <input x-ref="pendInput" type="text" x-model="qPend"
                                   @focus="openPend = true"
                                   @keydown.backspace="if (qPend === '' && filter.pendidikan.length > 0) popPendidikan()"
                                   :placeholder="filter.pendidikan.length === 0 ? 'Pilih Pendidikan' : ''"
                                   class="flex-1 min-w-[95px] bg-transparent text-[13.5px] text-slate-800 placeholder:text-slate-400 py-0.5 px-1 focus:outline-none">
                            <button type="button" x-show="filter.pendidikan.length > 0"
                                    @click.stop="clearPendidikan(); qPend = ''"
                                    class="text-slate-400 hover:text-slate-700 font-bold px-1 text-sm cursor-pointer" title="Hapus Semua Pilihan">&times;</button>
                        </div>

                        <div x-show="openPend" x-cloak x-transition.opacity.duration.100ms
                             class="absolute left-0 right-0 z-40 mt-1 rounded-xl bg-white border border-slate-200 shadow-lg max-h-52 overflow-y-auto py-1 text-[13px]">
                            <template x-for="opt in pendidikanOptions.filter(o => o.toLowerCase().includes(qPend.toLowerCase()))" :key="opt">
                                <button type="button"
                                        @click.stop="togglePendidikan(opt); qPend = ''"
                                        :class="filter.pendidikan.includes(opt) ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-slate-100'"
                                        class="w-full flex items-center justify-between px-3 py-1.5 text-left cursor-pointer">
                                    <span x-text="opt"></span>
                                    <span x-show="filter.pendidikan.includes(opt)" class="text-xs font-bold">&check;</span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Jurusan Multi-Select Tag Box (col-4, Terfilter Berdasarkan Pendidikan) --}}
                    <div class="md:col-span-4 relative"
                         x-data="{ openJur: false, qJur: '' }"
                         @click.away="openJur = false"
                         @keydown.escape.window="openJur = false">
                        <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Jurusan</label>
                        <div @click="openJur = true; $nextTick(() => $refs.jurInput?.focus())"
                             :class="filter.pendidikan.length === 0 ? 'bg-slate-100/80' : 'bg-white'"
                             class="w-full min-h-[38px] rounded-lg border-[1.5px] border-slate-300 px-2 py-1 flex flex-wrap items-center gap-1.5 cursor-text focus-within:border-blue-600 focus-within:ring-3 focus-within:ring-blue-600/15 transition">
                            <template x-for="jId in filter.jurusan_ids" :key="jId">
                                <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 px-2.5 py-0.5 text-xs font-semibold max-w-full">
                                    <span class="truncate max-w-[190px]" :title="jurusanLabelById(jId)" x-text="jurusanLabelById(jId)"></span>
                                    <button type="button" @click.stop="removeJurusan(jId)" class="hover:text-blue-950 font-bold leading-none shrink-0 cursor-pointer">&times;</button>
                                </span>
                            </template>
                            <input x-ref="jurInput" type="text" x-model="qJur"
                                   @focus="openJur = true"
                                   @keydown.backspace="if (qJur === '' && filter.jurusan_ids.length > 0) filter.jurusan_ids.pop()"
                                   :placeholder="filter.jurusan_ids.length > 0
                                        ? ''
                                        : (filter.pendidikan.length === 0
                                            ? 'Pilih Pendidikan dahulu'
                                            : (loadingSkills ? 'Memuat jurusan...' : 'Pilih Jurusan'))"
                                   class="flex-1 min-w-[110px] bg-transparent text-[13.5px] text-slate-800 placeholder:text-slate-400 py-0.5 px-1 focus:outline-none">
                            <button type="button" x-show="filter.jurusan_ids.length > 0"
                                    @click.stop="filter.jurusan_ids = []; qJur = ''"
                                    class="text-slate-400 hover:text-slate-700 font-bold px-1 text-sm cursor-pointer" title="Hapus Semua Jurusan">&times;</button>
                        </div>

                        <div x-show="openJur" x-cloak x-transition.opacity.duration.100ms
                             class="absolute left-0 right-0 z-40 mt-1 rounded-xl bg-white border border-slate-200 shadow-lg overflow-hidden text-[12.5px]">
                            <template x-if="filter.pendidikan.length === 0">
                                <div class="px-3.5 py-3 text-slate-500 text-xs">
                                    Pilih minimal 1 <strong class="text-slate-700">Pendidikan</strong> terlebih dahulu untuk menampilkan daftar jurusan.
                                </div>
                            </template>

                            <template x-if="filter.pendidikan.length > 0 && loadingSkills">
                                <div class="px-3.5 py-3 text-blue-600 text-xs font-medium">
                                    Memuat daftar jurusan...
                                </div>
                            </template>

                            <template x-if="filter.pendidikan.length > 0 && !loadingSkills">
                                <div class="max-h-56 overflow-y-auto py-1">
                                    <template x-for="j in filteredJurusanList(qJur)" :key="j.id">
                                        <button type="button"
                                                @click.stop="toggleJurusan(j.id); qJur = ''"
                                                :class="isJurusanSelected(j.id) ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-slate-100'"
                                                class="w-full flex items-center justify-between gap-2 px-3 py-1.5 text-left cursor-pointer">
                                            <span class="break-words leading-snug" x-text="formatJurusanOption(j)"></span>
                                            <span x-show="isJurusanSelected(j.id)" class="text-xs font-bold shrink-0">&check;</span>
                                        </button>
                                    </template>

                                    <div x-show="filteredJurusanList(qJur).length === 0"
                                         class="px-3.5 py-3 text-slate-400 text-xs">
                                        Tidak ada pilihan jurusan pada jenjang pendidikan ini.
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Jenis Kelamin (col-2) --}}
                    <div class="md:col-span-2">
                        <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Jenis Kelamin</label>
                        <select x-model="filter.jk"
                                class="w-full h-[38px] rounded-lg border-[1.5px] border-slate-300 bg-white px-3 text-[13.5px] text-slate-800 focus:border-blue-600 focus:ring-3 focus:ring-blue-600/15 focus:outline-none">
                            <option value="">Semua</option>
                            @foreach (\App\Models\Pekerja::JENIS_KELAMIN_OPTIONS as $jk)
                                <option value="{{ $jk }}">{{ $jk }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Baris 3: Checkbox Semua Keterampilan + Keterampilan 1 (col-4) | Keterampilan 2 (col-4) | Keterampilan 3 (col-4) --}}
                <div class="space-y-2">
                    <div class="flex items-center">
                        <label class="inline-flex items-center gap-2 text-[12.5px] font-semibold text-slate-700 cursor-pointer select-none">
                            <input type="checkbox"
                                   x-model="filter.semua_keterampilan"
                                   @change="onSemuaKeterampilanChange()"
                                   class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-600/20 cursor-pointer">
                            <span>Semua Keterampilan</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-x-4 gap-y-3">
                        <div class="md:col-span-4">
                            <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Keterampilan 1</label>
                            <input type="text" x-model="filter.ket1" :disabled="filter.semua_keterampilan" placeholder="Ketik kata kunci keterampilan..."
                                   class="w-full h-[38px] rounded-lg border-[1.5px] border-slate-300 bg-white px-3 text-[13.5px] text-slate-800 placeholder:text-slate-400 focus:border-blue-600 focus:ring-3 focus:ring-blue-600/15 focus:outline-none disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Keterampilan 2</label>
                            <input type="text" x-model="filter.ket2" :disabled="filter.semua_keterampilan" placeholder="Ketik kata kunci keterampilan..."
                                   class="w-full h-[38px] rounded-lg border-[1.5px] border-slate-300 bg-white px-3 text-[13.5px] text-slate-800 placeholder:text-slate-400 focus:border-blue-600 focus:ring-3 focus:ring-blue-600/15 focus:outline-none disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Keterampilan 3</label>
                            <input type="text" x-model="filter.ket3" :disabled="filter.semua_keterampilan" placeholder="Ketik kata kunci keterampilan..."
                                   class="w-full h-[38px] rounded-lg border-[1.5px] border-slate-300 bg-white px-3 text-[13.5px] text-slate-800 placeholder:text-slate-400 focus:border-blue-600 focus:ring-3 focus:ring-blue-600/15 focus:outline-none disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
                        </div>
                    </div>
                </div>

                {{-- Baris 4: Tahun Lulus (col-4) | Penempatan (col-4) --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-x-4 gap-y-3">
                    <div class="md:col-span-4">
                        <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Tahun Lulus</label>
                        <input type="text" x-model="filter.thn_lulus"
                               class="w-full h-[38px] rounded-lg border-[1.5px] border-slate-300 bg-white px-3 text-[13.5px] text-slate-800 focus:border-blue-600 focus:ring-3 focus:ring-blue-600/15 focus:outline-none">
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-[12.5px] font-semibold text-slate-700 mb-1.5">Penempatan</label>
                        <div @click="$nextTick(() => $refs.penempatanInput?.focus())"
                             class="w-full min-h-[38px] rounded-lg border-[1.5px] border-slate-300 bg-white px-2 py-1 flex flex-wrap items-center gap-1.5 cursor-text focus-within:border-blue-600 focus-within:ring-3 focus-within:ring-blue-600/15 transition">
                            <template x-for="(item, idx) in filter.penempatan" :key="'chip-pen-'+idx">
                                <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 px-2.5 py-0.5 text-xs font-semibold max-w-full">
                                    <span class="truncate max-w-[180px]" :title="item" x-text="item"></span>
                                    <button type="button" @click.stop="removePenempatan(idx)" class="hover:text-blue-950 font-bold leading-none shrink-0 cursor-pointer">&times;</button>
                                </span>
                            </template>
                            <input x-ref="penempatanInput" type="text" x-model="draftPenempatan"
                                   @keydown.enter="if (draftPenempatan.trim() !== '') { $event.preventDefault(); commitPenempatanDraft(); }"
                                   @input="handlePenempatanInput()"
                                   @blur="commitPenempatanDraft()"
                                   @keydown.backspace="if (draftPenempatan === '' && filter.penempatan.length > 0) filter.penempatan.pop()"
                                   :placeholder="filter.penempatan.length === 0 ? 'Ketik kata kunci, Enter / koma untuk tambah...' : 'Tambah kata kunci...'"
                                   class="flex-1 min-w-[140px] bg-transparent text-[13.5px] text-slate-800 placeholder:text-slate-400 py-0.5 px-1 focus:outline-none">
                            <button type="button" x-show="filter.penempatan.length > 0 || draftPenempatan !== ''"
                                    @click.stop="clearPenempatan()"
                                    class="text-slate-400 hover:text-slate-700 font-bold px-1 text-sm cursor-pointer" title="Hapus Semua Penempatan">&times;</button>
                        </div>
                    </div>
                </div>

                {{-- Baris 5: Tombol Filter (col-2) | Tombol Excel (col-2) | Tombol Reset (col-2) --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 md:grid-cols-12 gap-x-4 gap-y-2 pt-1">
                    <div class="md:col-span-2">
                        <button type="submit" :disabled="loading"
                                class="w-full h-[38px] inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[13.5px] font-semibold shadow-xs transition disabled:opacity-60 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <span x-text="loading ? 'Memuat...' : 'Filter'"></span>
                        </button>
                    </div>
                    <div class="md:col-span-2">
                        <button type="button" @click="submitExcel()"
                                class="w-full h-[38px] inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[13.5px] font-semibold shadow-xs transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Excel</span>
                        </button>
                    </div>
                    <div class="md:col-span-2">
                        <button type="button" @click="resetFilter()" :disabled="loading"
                                class="w-full h-[38px] inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-[13.5px] font-semibold shadow-2xs transition disabled:opacity-60 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Reset</span>
                        </button>
                    </div>
                </div>
            </form>

            {{-- Hidden POST Form for Clean-URL Excel Export (Array Safe for Commas) --}}
            <form x-ref="excelForm" method="POST" action="{{ route('laporan.export-excel.post') }}" class="hidden">
                @csrf
                <input type="hidden" name="jenis" :value="filter.jenis">
                <input type="hidden" name="tgl_awal" :value="filter.tgl_awal">
                <input type="hidden" name="tgl_akhir" :value="filter.tgl_akhir">
                <input type="hidden" name="bulan" :value="filter.bulan">
                <input type="hidden" name="kecamatan_id" :value="filter.kecamatan_id">
                <input type="hidden" name="jk" :value="filter.jk">
                <input type="hidden" name="thn_lulus" :value="filter.thn_lulus">
                <template x-for="(pen, i) in filter.penempatan" :key="'pen-'+i">
                    <input type="hidden" name="penempatan[]" :value="pen">
                </template>
                <template x-for="(p, i) in filter.pendidikan" :key="'p-'+i">
                    <input type="hidden" name="pendidikan[]" :value="p">
                </template>
                <template x-for="(jId, i) in filter.jurusan_ids" :key="'j-'+i">
                    <input type="hidden" name="jurusan_ids[]" :value="jId">
                </template>
                <input type="hidden" name="semua_keterampilan" :value="filter.semua_keterampilan ? 1 : 0">
                <input type="hidden" name="ket1" :value="filter.ket1">
                <input type="hidden" name="ket2" :value="filter.ket2">
                <input type="hidden" name="ket3" :value="filter.ket3">
            </form>

            {{-- Results Table: 12 Legacy Columns, 10 Rows / Page, Tanpa Geser Horizontal --}}
            <div class="rounded-xl border border-slate-200 overflow-hidden">
                <div class="w-full">
                    <table class="w-full table-fixed text-[11px] text-left">
                        <colgroup>
                            <col class="w-[3.5%]">
                            <col class="w-[11.5%]">
                            <col class="w-[10.5%]">
                            <col class="w-[11%]">
                            <col class="w-[10%]">
                            <col class="w-[6.5%]">
                            <col class="w-[7.5%]">
                            <col class="w-[8.5%]">
                            <col class="w-[7.5%]">
                            <col class="w-[7.5%]">
                            <col class="w-[9.5%]">
                            <col class="w-[6.5%]">
                        </colgroup>
                        <thead class="bg-slate-50 text-[10.5px] uppercase text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="px-1.5 py-3 text-center font-bold">No</th>
                                <th class="px-1.5 py-3 text-center font-bold">Nomor</th>
                                <th class="px-1.5 py-3 text-center font-bold">NIK</th>
                                <th class="px-1.5 py-3 text-center font-bold">Nama</th>
                                <th class="px-1.5 py-3 text-center font-bold">TTL</th>
                                <th class="px-1 py-3 text-center font-bold">Pendidikan</th>
                                <th class="px-1.5 py-3 text-center font-bold">Kabupaten</th>
                                <th class="px-1.5 py-3 text-center font-bold">Kecamatan</th>
                                <th class="px-1.5 py-3 text-center font-bold">Kelurahan</th>
                                <th class="px-1.5 py-3 text-center font-bold">Desa</th>
                                <th class="px-1.5 py-3 text-center font-bold">Alamat</th>
                                <th class="px-1 py-3 text-center font-bold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100" :class="loading ? 'opacity-50 pointer-events-none' : ''">
                            <template x-for="(row, idx) in rows" :key="row.id">
                                <tr class="odd:bg-slate-50/40 hover:bg-slate-100/70 align-middle transition">
                                    <td class="px-1.5 py-2.5 text-center text-slate-500 font-medium" x-text="(meta.from || 1) + idx"></td>
                                    <td class="px-1.5 py-2.5 font-mono font-bold text-blue-700 break-all leading-snug" x-text="row.nomor"></td>
                                    <td class="px-1.5 py-2.5 font-mono text-slate-700 break-all leading-snug" x-text="row.nik"></td>
                                    <td class="px-1.5 py-2.5 font-semibold text-slate-900 break-words leading-snug" x-text="row.nama"></td>
                                    <td class="px-1.5 py-2.5 text-slate-600 break-words leading-snug" x-text="row.ttl"></td>
                                    <td class="px-1 py-2.5 text-center">
                                        <span class="inline-flex rounded-md bg-blue-50 text-blue-700 px-1.5 py-0.5 text-[10.5px] font-semibold" x-text="row.pendidikan"></span>
                                    </td>
                                    <td class="px-1.5 py-2.5 text-slate-600 break-words leading-snug" x-text="row.nama_kabupaten"></td>
                                    <td class="px-1.5 py-2.5 text-slate-600 break-words leading-snug" x-text="row.nama_kecamatan"></td>
                                    <td class="px-1.5 py-2.5 text-slate-600 break-words leading-snug" x-text="row.nama_kelurahan"></td>
                                    <td class="px-1.5 py-2.5 text-slate-600 break-words leading-snug" x-text="row.nama_desa"></td>
                                    <td class="px-1.5 py-2.5 text-slate-600 break-words leading-snug">
                                        <div class="line-clamp-2" :title="row.alamat" x-text="row.alamat"></div>
                                    </td>
                                    <td class="px-1 py-2.5">
                                        <div class="flex items-center justify-center gap-1">
                                            <a :href="row.cetak_url" target="_blank" title="Cetak Kartu"
                                               class="p-1.5 rounded-md bg-amber-500 text-white hover:bg-amber-600 transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            </a>
                                            <button type="button" @click="openDetail(row.id)" title="Detail Pekerja"
                                                    class="p-1.5 rounded-md bg-cyan-500 text-white hover:bg-cyan-600 transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>

                            <tr x-show="rows.length === 0" x-cloak>
                                <td colspan="12" class="px-4 py-10 text-center text-slate-400 text-sm">
                                    Tidak ada data yang cocok dengan filter laporan.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- Footer Info & AJAX POST Pagination (10 Rows / Page) --}}
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                    <div class="text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700" x-text="meta.from || 0"></span>
                        sampai <span class="font-semibold text-slate-700" x-text="meta.to || 0"></span>
                        dari <span class="font-semibold text-slate-700" x-text="meta.total"></span> data
                    </div>
                    <div x-show="meta.last_page > 1" x-cloak class="flex items-center gap-1">
                        <button type="button"
                                @click="changePage(meta.current_page - 1)"
                                :disabled="meta.current_page <= 1 || loading"
                                class="px-3 py-1.5 rounded-md border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-100 disabled:opacity-40 disabled:pointer-events-none cursor-pointer">
                            &laquo; Prev
                        </button>
                        <template x-for="(pg, idx) in pageButtons" :key="idx">
                            <div>
                                <template x-if="pg === '...'">
                                    <span class="px-2 py-1.5 text-slate-400">...</span>
                                </template>
                                <template x-if="pg !== '...'">
                                    <button type="button"
                                            @click="changePage(pg)"
                                            :disabled="loading"
                                            :class="pg === meta.current_page ? 'bg-blue-600 text-white border-blue-600 font-bold' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100 font-medium'"
                                            class="min-w-8 px-2.5 py-1.5 rounded-md border transition cursor-pointer"
                                            x-text="pg">
                                    </button>
                                </template>
                            </div>
                        </template>
                        <button type="button"
                                @click="changePage(meta.current_page + 1)"
                                :disabled="meta.current_page >= meta.last_page || loading"
                                class="px-3 py-1.5 rounded-md border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-100 disabled:opacity-40 disabled:pointer-events-none cursor-pointer">
                            Next &raquo;
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Detail Data Pekerja (Read-only, Sesuai Legacy laporan.php) --}}
    <div x-show="detailOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-start justify-center p-4 sm:p-6">
        <div class="w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden my-6">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-white">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Detail Data Pekerja</h3>
                    <p class="text-xs text-slate-500" x-show="detail.nomor" x-text="'No. Pendaftaran: ' + detail.nomor"></p>
                </div>
                <button type="button" @click="detailOpen = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">NIK</label>
                        <input type="text" :value="detail.nik" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nama</label>
                        <input type="text" :value="detail.nama" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Telpon</label>
                        <input type="text" :value="detail.telpon" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tempat Lahir</label>
                        <input type="text" :value="detail.tempat" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Lahir</label>
                        <input type="text" :value="detail.tanggal_lahir" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Kelamin</label>
                        <input type="text" :value="detail.jenis_kelamin" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                        <input type="text" :value="detail.status_perkawinan" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Agama</label>
                        <input type="text" :value="detail.agama" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kabupaten</label>
                        <input type="text" :value="detail.nama_kabupaten" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kecamatan</label>
                        <input type="text" :value="detail.nama_kecamatan" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kelurahan</label>
                        <input type="text" :value="detail.nama_kelurahan" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Desa</label>
                        <input type="text" :value="detail.nama_desa" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Alamat</label>
                    <input type="text" :value="detail.alamat" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Pendidikan</label>
                        <input type="text" :value="detail.pendidikan" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Jurusan</label>
                        <input type="text" :value="detail.jurusan" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Keterampilan 1</label>
                        <input type="text" :value="detail.keterampilan1" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Keterampilan 2</label>
                        <input type="text" :value="detail.keterampilan2" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Keterampilan 3</label>
                        <input type="text" :value="detail.keterampilan3" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Penempatan</label>
                        <input type="text" :value="detail.penempatan" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Jabatan</label>
                        <input type="text" :value="detail.jabatan" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-800">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 bg-slate-50/40 -mx-6 -mb-6 px-6 py-4 flex justify-end">
                    <button type="button" @click="detailOpen = false" class="px-5 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function laporanManager() {
    const cleanUrl = @js(route('laporan.index'));
    const endpoints = {
        filter: @js(route('laporan.filter')),
        skills: @js(route('laporan.keterampilan-options')),
        detail: @js(route('pekerja.detail')),
    };
    const initial = @js($initialPayload);
    const todayIso = @js(now()->format('Y-m-d'));
    const currentYm = @js(now()->format('Y-m'));
    const kecamatansList = @js($kecamatans->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama])->values());
    const pendidikanOptions = @js(\App\Models\Pekerja::PENDIDIKAN_OPTIONS);

    return {
        rows: initial.data || [],
        meta: initial.meta || { current_page: 1, last_page: 1, per_page: 10, total: 0, from: null, to: null },
        loading: false,
        loadingSkills: false,
        skillReqId: 0,
        draftPenempatan: '',
        kecamatansList,
        pendidikanOptions,
        jurusanOptions: [],
        filter: {
            jenis: @js($filters['jenis']),
            tgl_awal: @js($filters['tgl_awal']),
            tgl_akhir: @js($filters['tgl_akhir']),
            bulan: @js($filters['bulan']),
            kecamatan_id: @js((string) $filters['kecamatan_id']),
            pendidikan: @js($filters['pendidikan']),
            jurusan_ids: @js($filters['jurusan_ids']),
            jk: @js($filters['jk']),
            semua_keterampilan: @js($filters['semua_keterampilan']),
            ket1: @js($filters['ket1']),
            ket2: @js($filters['ket2']),
            ket3: @js($filters['ket3']),
            thn_lulus: @js($filters['thn_lulus']),
            penempatan: @js($filters['penempatan']),
        },
        detailOpen: false,
        detail: {},

        init() {
            if (window.location.search) {
                window.history.replaceState({}, '', cleanUrl);
            }
            if (this.filter.pendidikan.length > 0) {
                this.syncKeterampilanOptions();
            }
        },

        get selectedKecamatanName() {
            const id = Number(this.filter.kecamatan_id || 0);
            if (id <= 0) return '';
            return this.kecamatansList.find(k => Number(k.id) === id)?.nama || '';
        },

        onSemuaKeterampilanChange() {
            if (this.filter.semua_keterampilan) {
                this.filter.ket1 = '';
                this.filter.ket2 = '';
                this.filter.ket3 = '';
            }
        },

        async togglePendidikan(opt) {
            const idx = this.filter.pendidikan.indexOf(opt);
            if (idx === -1) {
                this.filter.pendidikan.push(opt);
            } else {
                this.filter.pendidikan.splice(idx, 1);
            }
            await this.syncKeterampilanOptions();
        },

        async removePendidikan(opt) {
            this.filter.pendidikan = this.filter.pendidikan.filter(p => p !== opt);
            await this.syncKeterampilanOptions();
        },

        async popPendidikan() {
            this.filter.pendidikan.pop();
            await this.syncKeterampilanOptions();
        },

        async clearPendidikan() {
            this.filter.pendidikan = [];
            await this.syncKeterampilanOptions();
        },

        async syncKeterampilanOptions() {
            const reqId = ++this.skillReqId;

            if (this.filter.pendidikan.length === 0) {
                this.jurusanOptions = [];
                this.filter.jurusan_ids = [];
                this.loadingSkills = false;
                return;
            }

            this.loadingSkills = true;
            try {
                const res = await window.sipentakerFetch(endpoints.skills, {
                    method: 'POST',
                    body: { pendidikan: this.filter.pendidikan },
                });

                if (reqId !== this.skillReqId) return;

                const jurOpts = Array.isArray(res.jurusans) ? res.jurusans : [];
                this.jurusanOptions = jurOpts;

                const jurSet = new Set(jurOpts.map(j => Number(j.id)));
                this.filter.jurusan_ids = this.filter.jurusan_ids.filter(id => jurSet.has(Number(id)));
            } catch (err) {
                if (reqId === this.skillReqId) {
                    console.error(err);
                }
            } finally {
                if (reqId === this.skillReqId) {
                    this.loadingSkills = false;
                }
            }
        },

        formatJurusanOption(j) {
            return this.filter.pendidikan.length > 1
                ? `${j.nama} (${j.pendidikan})`
                : j.nama;
        },

        jurusanLabelById(id) {
            const found = this.jurusanOptions.find(j => Number(j.id) === Number(id));
            return found ? this.formatJurusanOption(found) : `#${id}`;
        },

        filteredJurusanList(query) {
            const q = (query || '').trim().toLowerCase();
            if (q === '') return this.jurusanOptions;
            return this.jurusanOptions.filter(j => this.formatJurusanOption(j).toLowerCase().includes(q));
        },

        isJurusanSelected(id) {
            return this.filter.jurusan_ids.some(x => Number(x) === Number(id));
        },

        toggleJurusan(id) {
            const numId = Number(id);
            const idx = this.filter.jurusan_ids.findIndex(x => Number(x) === numId);
            if (idx === -1) {
                this.filter.jurusan_ids.push(numId);
            } else {
                this.filter.jurusan_ids.splice(idx, 1);
            }
        },

        removeJurusan(id) {
            const numId = Number(id);
            this.filter.jurusan_ids = this.filter.jurusan_ids.filter(x => Number(x) !== numId);
        },

        get pageButtons() {
            const total = this.meta.last_page || 1;
            const current = this.meta.current_page || 1;
            if (total <= 7) {
                return Array.from({ length: total }, (_, i) => i + 1);
            }
            const pages = [1];
            if (current > 3) pages.push('...');
            const start = Math.max(2, current - 1);
            const end = Math.min(total - 1, current + 1);
            for (let p = start; p <= end; p++) pages.push(p);
            if (current < total - 2) pages.push('...');
            pages.push(total);
            return pages;
        },

        handlePenempatanInput() {
            if (this.draftPenempatan.includes(',')) {
                this.commitPenempatanDraft();
            }
        },

        commitPenempatanDraft() {
            const raw = String(this.draftPenempatan || '');
            if (raw.trim() === '') {
                this.draftPenempatan = '';
                return;
            }
            const parts = raw.split(',').map(s => s.trim()).filter(s => s !== '' && s !== '-');
            for (const part of parts) {
                const exists = this.filter.penempatan.some(p => p.toLowerCase() === part.toLowerCase());
                if (!exists) {
                    this.filter.penempatan.push(part);
                }
            }
            this.draftPenempatan = '';
        },

        removePenempatan(idx) {
            this.filter.penempatan.splice(idx, 1);
        },

        clearPenempatan() {
            this.filter.penempatan = [];
            this.draftPenempatan = '';
        },

        async loadTable(page = 1) {
            this.commitPenempatanDraft();
            this.loading = true;
            try {
                const res = await window.sipentakerFetch(endpoints.filter, {
                    method: 'POST',
                    body: {
                        ...this.filter,
                        page,
                    },
                });
                this.rows = res.data || [];
                this.meta = res.meta || this.meta;
            } catch (err) {
                window.siapAlert(err.message);
            } finally {
                this.loading = false;
            }
        },

        async applyFilter() {
            await this.loadTable(1);
        },

        async resetFilter() {
            this.filter.jenis = 'tanggal';
            this.filter.tgl_awal = todayIso;
            this.filter.tgl_akhir = todayIso;
            this.filter.bulan = currentYm;
            this.filter.kecamatan_id = '0';
            this.filter.pendidikan = [];
            this.filter.jurusan_ids = [];
            this.filter.jk = '';
            this.filter.semua_keterampilan = false;
            this.filter.ket1 = '';
            this.filter.ket2 = '';
            this.filter.ket3 = '';
            this.filter.thn_lulus = '';
            this.filter.penempatan = [];
            this.draftPenempatan = '';
            this.jurusanOptions = [];
            await this.loadTable(1);
        },

        async changePage(page) {
            if (page < 1 || page > this.meta.last_page || page === this.meta.current_page) return;
            await this.loadTable(page);
        },

        submitExcel() {
            this.commitPenempatanDraft();
            this.$nextTick(() => {
                this.$refs.excelForm.submit();
            });
        },

        async openDetail(id) {
            try {
                const data = await window.sipentakerFetch(endpoints.detail, {
                    method: 'POST',
                    body: { id },
                });
                this.detail = data;
                this.detailOpen = true;
            } catch (err) {
                window.siapAlert(err.message);
            }
        }
    };
}
</script>
@endpush
