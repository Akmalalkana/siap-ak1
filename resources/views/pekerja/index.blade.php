@extends('layouts.app')

@section('title', 'Data Pencari Kerja')
@section('page_title', 'Data Pencari Kerja')
@section('page_subtitle', 'Kelola biodata pencari kerja, formulir AK/I, dan cetak kartu pendaftaran')

@section('content')
<div x-data="pekerjaManager()" x-init="init()" class="space-y-4">
    {{-- Toast Notification --}}
    <div x-show="toastMsg" x-cloak x-transition
         class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between shadow-xs">
        <span x-text="toastMsg"></span>
        <button type="button" @click="toastMsg = ''" class="text-emerald-600 hover:text-emerald-900 font-bold cursor-pointer">&times;</button>
    </div>

    {{-- Toolbar & Filter (AJAX POST - URL Tetap Bersih) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Daftar Pencari Kerja</h2>
                <p class="text-xs text-slate-500">
                    Menampilkan <span class="font-semibold text-slate-700" x-text="meta.total"></span> data sesuai filter aktif
                </p>
            </div>
            <button type="button" @click="openCreate()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 text-sm font-semibold shadow-xs transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Tambah Data Pekerja
            </button>
        </div>

        <form @submit.prevent="applyFilter()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-100">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Filter</label>
                <select x-model="filter.jenis"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    <option value="tanggal">Per Tanggal</option>
                    <option value="bulan">Per Bulan</option>
                </select>
            </div>

            <div x-show="filter.jenis === 'tanggal'">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Tanggal</label>
                <x-date-picker
                    name="isi_filter_tanggal"
                    :value="$jenisFilter === 'tanggal' ? $isiFilter : now()->format('Y-m-d')"
                    x-model="filter.tanggal"
                />
            </div>

            <div x-show="filter.jenis === 'bulan'" x-cloak>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Bulan</label>
                <x-month-picker
                    name="isi_filter_bulan"
                    :value="$jenisFilter === 'bulan' ? $isiFilter : now()->format('Y-m')"
                    x-model="filter.bulan"
                />
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Cari Cepat (Nama / NIK / Nomor)</label>
                <input type="text" x-model="filter.search" placeholder="Ketik nama, NIK, atau nomor AK/I..."
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" :disabled="loading"
                        class="flex-1 rounded-xl bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 text-sm font-semibold disabled:opacity-60 cursor-pointer">
                    <span x-text="loading ? 'Memuat...' : 'Filter'"></span>
                </button>
                <button type="button" @click="resetFilter()" :disabled="loading"
                        class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                    Reset
                </button>
            </div>
        </form>
    </div>

    {{-- Table: Fixed Full-Fit Layout (10 Rows / Page, Tanpa Geser Horizontal) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="w-full">
            <table class="w-full table-fixed text-xs text-left">
                <colgroup>
                    <col class="w-[4%]">
                    <col class="w-[15%]">
                    <col class="w-[18%]">
                    <col class="w-[13%]">
                    <col class="w-[8%]">
                    <col class="w-[16%]">
                    <col class="w-[14%]">
                    <col class="w-[12%]">
                </colgroup>
                <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-2 py-3 text-center">No</th>
                        <th class="px-2.5 py-3">Nomor AK/I</th>
                        <th class="px-2.5 py-3">NIK &amp; Nama</th>
                        <th class="px-2.5 py-3">TTL</th>
                        <th class="px-2 py-3 text-center">Pend.</th>
                        <th class="px-2.5 py-3">Wilayah</th>
                        <th class="px-2.5 py-3">Alamat</th>
                        <th class="px-2 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" :class="loading ? 'opacity-50 pointer-events-none' : ''">
                    <template x-for="(p, idx) in rows" :key="p.id">
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="px-2 py-2.5 text-center text-slate-500 font-medium" x-text="(meta.from || 1) + idx"></td>
                            <td class="px-2.5 py-2.5 font-mono text-[11px] font-bold text-blue-700 break-all leading-snug" x-text="p.nomor"></td>
                            <td class="px-2.5 py-2.5 break-words leading-snug">
                                <div class="font-semibold text-slate-900" x-text="p.nama"></div>
                                <div class="text-[11px] text-slate-500 font-mono break-all mt-0.5" x-text="p.nik"></div>
                            </td>
                            <td class="px-2.5 py-2.5 text-slate-600 break-words leading-snug">
                                <div class="font-medium text-slate-700" x-text="p.tempat"></div>
                                <div class="text-[11px] text-slate-500" x-text="p.tanggal_lahir_indo"></div>
                            </td>
                            <td class="px-2 py-2.5 text-center">
                                <span class="inline-flex rounded-md bg-blue-50 text-blue-700 px-1.5 py-0.5 text-[11px] font-semibold" x-text="p.pendidikan"></span>
                            </td>
                            <td class="px-2.5 py-2.5 text-slate-600 break-words leading-snug">
                                <div class="font-medium text-slate-700" x-text="p.kecamatan + ', ' + p.kabupaten"></div>
                                <div class="text-[11px] text-slate-400" x-text="p.desa_kelurahan"></div>
                            </td>
                            <td class="px-2.5 py-2.5 text-slate-600 break-words leading-snug">
                                <div class="line-clamp-2" :title="p.alamat" x-text="p.alamat"></div>
                            </td>
                            <td class="px-1.5 py-2.5">
                                <div class="flex items-center justify-center gap-1">
                                    <a :href="p.cetak_url" target="_blank" title="Cetak Kartu AK/I (PDF)"
                                       class="p-1.5 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </a>
                                    <button type="button" @click="openDetail(p.id)" title="Detail"
                                            class="p-1.5 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                    <button type="button" @click="openEdit(p.id)" title="Edit"
                                            class="p-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                    <button type="button" @click="deletePekerja(p.id, p.nama)" title="Hapus"
                                            class="p-1.5 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <tr x-show="rows.length === 0" x-cloak>
                        <td colspan="8" class="px-4 py-10 text-center text-slate-400 text-sm">
                            Tidak ada data pencari kerja untuk filter ini.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- AJAX POST Pagination (10 Rows / Page) --}}
        <div x-show="meta.last_page > 1" x-cloak
             class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <div class="text-slate-500">
                Menampilkan <span class="font-semibold text-slate-700" x-text="meta.from || 0"></span>
                sampai <span class="font-semibold text-slate-700" x-text="meta.to || 0"></span>
                dari <span class="font-semibold text-slate-700" x-text="meta.total"></span> data
            </div>
            <div class="flex items-center gap-1">
                <button type="button"
                        @click="changePage(meta.current_page - 1)"
                        :disabled="meta.current_page <= 1 || loading"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-100 disabled:opacity-40 disabled:pointer-events-none cursor-pointer">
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
                                    class="min-w-8 px-2.5 py-1.5 rounded-lg border transition cursor-pointer"
                                    x-text="pg">
                            </button>
                        </template>
                    </div>
                </template>
                <button type="button"
                        @click="changePage(meta.current_page + 1)"
                        :disabled="meta.current_page >= meta.last_page || loading"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-100 disabled:opacity-40 disabled:pointer-events-none cursor-pointer">
                    Next &raquo;
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Form Tambah / Edit / Detail --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-start justify-center p-4 sm:p-6">
        <div class="w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden my-6">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div>
                    <h3 class="text-base font-bold text-slate-900" x-text="modalTitle"></h3>
                    <p class="text-xs text-slate-500" x-show="form.nomor" x-text="'No. Pendaftaran: ' + form.nomor"></p>
                </div>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <form @submit.prevent="submitForm" class="p-6 space-y-5">
                <div x-show="errorMsg" x-cloak class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700" x-text="errorMsg"></div>
                <div x-show="modalInfoMsg" x-cloak x-transition class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-xs font-medium text-emerald-800 flex items-center justify-between">
                    <span x-text="modalInfoMsg"></span>
                    <button type="button" @click="modalInfoMsg = ''" class="text-emerald-600 hover:text-emerald-900 font-bold ml-2 cursor-pointer">&times;</button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIK * <span class="text-slate-400 font-normal">(16 digit)</span></label>
                        <input type="text" x-model="form.nik" :disabled="readonly" required maxlength="16" inputmode="numeric" placeholder="16 digit NIK" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" x-model="form.nama" :disabled="readonly" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Telpon / HP</label>
                        <input type="text" x-model="form.telpon" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir</label>
                        <input type="text" x-model="form.tempat" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Tanggal Lahir <span class="text-blue-600 font-medium">(Tgl-Bln-Thn, cth: 31-01-2026)</span>
                        </label>
                        <input type="text" x-model="form.tanggal_lahir" :disabled="readonly"
                               placeholder="31-01-2026"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin *</label>
                        <select x-model="form.jenis_kelamin" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                            @foreach (\App\Models\Pekerja::JENIS_KELAMIN_OPTIONS as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status Perkawinan</label>
                        <select x-model="form.status_perkawinan" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                            @foreach (\App\Models\Pekerja::STATUS_PERKAWINAN_OPTIONS as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Agama</label>
                        <select x-model="form.agama" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                            @foreach (\App\Models\Pekerja::AGAMA_OPTIONS as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Cascading Wilayah --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kabupaten *</label>
                        <select x-model="form.kabupaten_id" @change="onKabupatenChange()" :disabled="readonly" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                            <option value="">-- Pilih Kabupaten --</option>
                            @foreach ($kabupatens as $kab)
                                <option value="{{ $kab->id }}">{{ $kab->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kecamatan *</label>
                        <select x-model="form.kecamatan_id" @change="onKecamatanChange()" :disabled="readonly || !form.kabupaten_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                            <option value="">-- Pilih Kecamatan --</option>
                            <template x-for="k in kecamatans" :key="k.id">
                                <option :value="String(k.id)" :selected="String(k.id) === String(form.kecamatan_id)" x-text="k.nama"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kelurahan</label>
                        <select x-model="form.kelurahan_id" :disabled="readonly || !form.kecamatan_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                            <option value="">-- Pilih Kelurahan (Opsional) --</option>
                            <template x-for="kel in kelurahans" :key="kel.id">
                                <option :value="String(kel.id)" :selected="String(kel.id) === String(form.kelurahan_id)" x-text="kel.nama"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Desa</label>
                        <select x-model="form.desa_id" :disabled="readonly || !form.kecamatan_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                            <option value="">-- Pilih Desa (Opsional) --</option>
                            <template x-for="des in desas" :key="des.id">
                                <option :value="String(des.id)" :selected="String(des.id) === String(form.desa_id)" x-text="des.nama"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap</label>
                    <input type="text" x-model="form.alamat" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                </div>

                {{-- Pendidikan & Keterampilan --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pendidikan Terakhir</label>
                        <select x-model="form.pendidikan" @change="onPendidikanChange()" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                            @foreach (\App\Models\Pekerja::PENDIDIKAN_OPTIONS as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="relative" x-data="{ openJur: false, qJur: '' }" @click.away="openJur = false">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jurusan</label>
                        <template x-if="readonly">
                            <input type="text" :value="selectedJurusanName || '-'" disabled class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-slate-100">
                        </template>
                        <template x-if="!readonly">
                            <div>
                                <div @click="openJur = !openJur; if (openJur) $nextTick(() => $refs.qJurInput?.focus())"
                                     class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm flex items-center justify-between cursor-pointer select-none">
                                    <span class="truncate" :class="selectedJurusanName ? 'text-slate-800' : 'text-slate-400'"
                                          x-text="selectedJurusanName || (jurusans.length === 0 ? '-- Tidak Ada Jurusan --' : '-- Pilih Jurusan --')"></span>
                                    <div class="flex items-center gap-1 shrink-0 ml-1">
                                        <button type="button" x-show="form.id_jurusan"
                                                @click.stop="form.id_jurusan = ''; qJur = ''"
                                                class="text-slate-400 hover:text-slate-700 font-bold px-1 cursor-pointer" title="Kosongkan Jurusan">&times;</button>
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                </div>

                                <div x-show="openJur" x-cloak x-transition.opacity.duration.100ms
                                     class="absolute left-0 right-0 z-50 mt-1 rounded-xl bg-white border border-slate-200 shadow-xl overflow-hidden">
                                    <div class="p-2 border-b border-slate-100">
                                        <input x-ref="qJurInput" type="text" x-model="qJur" @click.stop
                                               @keydown.enter.prevent="if (canQuickAddJurusan(qJur)) quickAddJurusan(qJur, () => { openJur = false; qJur = ''; })"
                                               placeholder="Cari atau ketik jurusan baru..."
                                               class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-blue-600 focus:outline-none">
                                    </div>
                                    <div class="max-h-48 overflow-y-auto py-1 text-xs">
                                        <button type="button"
                                                @click="form.id_jurusan = ''; openJur = false; qJur = ''"
                                                :class="!form.id_jurusan ? 'bg-blue-600 text-white font-semibold' : 'text-slate-500 hover:bg-slate-100'"
                                                class="w-full text-left px-3 py-1.5 cursor-pointer">
                                            -- Tanpa Jurusan --
                                        </button>
                                        <template x-for="j in jurusans.filter(item => item.nama.toLowerCase().includes(qJur.trim().toLowerCase()))" :key="j.id">
                                            <button type="button"
                                                    @click="form.id_jurusan = String(j.id); openJur = false; qJur = ''"
                                                    :class="String(form.id_jurusan) === String(j.id) ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-slate-100'"
                                                    class="w-full text-left px-3 py-1.5 cursor-pointer break-words flex items-center justify-between gap-2">
                                                <span x-text="j.nama"></span>
                                                <span x-show="normalizeJurusanText(qJur) !== '' && normalizeJurusanText(j.nama) === normalizeJurusanText(qJur)"
                                                      :class="String(form.id_jurusan) === String(j.id) ? 'bg-white/20 text-white' : 'bg-blue-50 text-blue-700'"
                                                      class="text-[10px] font-bold px-1.5 py-0.5 rounded shrink-0">Sudah Ada</span>
                                            </button>
                                        </template>
                                    </div>

                                    {{-- Inline Quick-Add Jurusan Button (Only When Not Duplicate) --}}
                                    <div x-show="canQuickAddJurusan(qJur)" class="p-2 bg-blue-50/70 border-t border-blue-100">
                                        <button type="button"
                                                :disabled="addingJurusan"
                                                @click.stop="quickAddJurusan(qJur, () => { openJur = false; qJur = ''; })"
                                                class="w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 text-xs font-semibold text-left flex items-center justify-between gap-2 shadow-xs disabled:opacity-60 cursor-pointer transition">
                                            <span class="break-words">
                                                + Tambah Jurusan "<strong x-text="normalizeJurusanText(qJur)"></strong>" (<span x-text="form.pendidikan"></span>)
                                            </span>
                                            <span class="shrink-0 text-[10px] bg-white/20 px-1.5 py-0.5 rounded" x-text="addingJurusan ? 'Menyimpan...' : 'Simpan'"></span>
                                        </button>
                                    </div>

                                    {{-- Info Notice When Exact Duplicate Exists --}}
                                    <div x-show="hasExactJurusanMatch(qJur)" class="px-3 py-2 bg-amber-50 border-t border-amber-100 text-[11px] text-amber-800">
                                        Jurusan "<strong x-text="normalizeJurusanText(qJur)"></strong>" sudah terdaftar pada <strong x-text="form.pendidikan"></strong> — silakan klik pilihan di atas.
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Lulus</label>
                        <input type="text" x-model="form.tahun_lulus" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100" placeholder="cth: 2025">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterampilan 1</label>
                        <input type="text" x-model="form.keterampilan1" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterampilan 2</label>
                        <input type="text" x-model="form.keterampilan2" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterampilan 3</label>
                        <input type="text" x-model="form.keterampilan3" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Penempatan</label>
                        <input type="text" x-model="form.penempatan" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan</label>
                        <input type="text" x-model="form.jabatan" :disabled="readonly" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" x-show="!readonly" :disabled="saving"
                            class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs disabled:opacity-50 cursor-pointer">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Data'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function pekerjaManager() {
    const cleanUrl = @js(route('pekerja.index'));
    const endpoints = {
        filter: @js(route('pekerja.filter')),
        detail: @js(route('pekerja.detail')),
        simpan: @js(route('pekerja.simpan')),
        quickAddJurusan: @js(route('pekerja.quick-add-jurusan')),
        hapus: @js(route('pekerja.hapus')),
        kecamatan: @js(route('api.wilayah.kecamatan')),
        desa: @js(route('api.wilayah.desa')),
        kelurahan: @js(route('api.wilayah.kelurahan')),
        jurusan: @js(route('api.wilayah.jurusan')),
    };
    const initial = @js($initialPayload);
    const todayIso = @js(now()->format('Y-m-d'));
    const currentYm = @js(now()->format('Y-m'));

    const preloadedKecamatans = @js($allKecamatans);
    const preloadedDesas = @js($allDesas);
    const preloadedKelurahans = @js($allKelurahans);
    const preloadedJurusans = @js($allJurusans);

    const emptyForm = () => ({
        id: null, nomor: '', nik: '', nama: '', telpon: '', tempat: '', tanggal_lahir: '',
        jenis_kelamin: 'Laki-laki', status_perkawinan: 'Belum Kawin', agama: 'Islam',
        kabupaten_id: '', kecamatan_id: '', kelurahan_id: '', desa_id: '',
        alamat: '', pendidikan: 'SMA', id_jurusan: '', tahun_lulus: '',
        keterampilan1: '', keterampilan2: '', keterampilan3: '', penempatan: '', jabatan: ''
    });

    return {
        rows: initial.data || [],
        meta: initial.meta || { current_page: 1, last_page: 1, per_page: 10, total: 0, from: null, to: null },
        loading: false,
        toastMsg: '',
        filter: {
            jenis: @js($jenisFilter),
            tanggal: @js($jenisFilter === 'tanggal' ? $isiFilter : now()->format('Y-m-d')),
            bulan: @js($jenisFilter === 'bulan' ? $isiFilter : now()->format('Y-m')),
            search: @js($search),
        },

        modalOpen: false,
        readonly: false,
        saving: false,
        addingJurusan: false,
        modalTitle: 'Tambah Data Pencari Kerja',
        errorMsg: '',
        modalInfoMsg: '',
        form: emptyForm(),
        kecamatans: [],
        desas: [],
        kelurahans: [],
        jurusans: [],

        get selectedJurusanName() {
            if (!this.form.id_jurusan) return '';
            const found = this.jurusans.find(j => String(j.id) === String(this.form.id_jurusan))
                || preloadedJurusans.find(j => String(j.id) === String(this.form.id_jurusan));
            return found ? found.nama : '';
        },

        init() {
            if (window.location.search) {
                window.history.replaceState({}, '', cleanUrl);
            }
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

        showToast(msg) {
            this.toastMsg = msg;
            setTimeout(() => {
                if (this.toastMsg === msg) this.toastMsg = '';
            }, 4000);
        },

        async loadTable(page = 1) {
            this.loading = true;
            try {
                const payload = {
                    jenis_filter: this.filter.jenis,
                    isi_filter: this.filter.jenis === 'bulan' ? this.filter.bulan : this.filter.tanggal,
                    search: this.filter.search,
                    page,
                };
                const res = await window.sipentakerFetch(endpoints.filter, {
                    method: 'POST',
                    body: payload,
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
            this.filter.tanggal = todayIso;
            this.filter.bulan = currentYm;
            this.filter.search = '';
            await this.loadTable(1);
        },

        async changePage(page) {
            if (page < 1 || page > this.meta.last_page || page === this.meta.current_page) return;
            await this.loadTable(page);
        },

        async openCreate() {
            this.form = emptyForm();
            this.kecamatans = [];
            this.desas = [];
            this.kelurahans = [];
            this.readonly = false;
            this.errorMsg = '';
            this.modalInfoMsg = '';
            this.modalTitle = 'Tambah Data Pencari Kerja';
            await this.fetchJurusans(this.form.pendidikan);
            this.modalOpen = true;
        },

        async openEdit(id) {
            await this.loadRecord(id, false, 'Edit Data Pencari Kerja');
        },

        async openDetail(id) {
            await this.loadRecord(id, true, 'Detail Data Pencari Kerja');
        },

        async loadRecord(id, isReadonly, title) {
            this.errorMsg = '';
            this.modalInfoMsg = '';
            this.readonly = isReadonly;
            this.modalTitle = title;
            try {
                const data = await window.sipentakerFetch(endpoints.detail, {
                    method: 'POST',
                    body: { id },
                });
                const kabId = data.kabupaten_id ? String(data.kabupaten_id) : '';
                const kecId = data.kecamatan_id ? String(data.kecamatan_id) : '';
                const kelId = data.kelurahan_id ? String(data.kelurahan_id) : '';
                const desId = data.desa_id ? String(data.desa_id) : '';
                const jurId = data.id_jurusan ? String(data.id_jurusan) : '';

                this.form = {
                    ...emptyForm(),
                    ...data,
                    kabupaten_id: kabId,
                    kecamatan_id: '',
                    kelurahan_id: '',
                    desa_id: '',
                    id_jurusan: '',
                };

                if (this.form.pendidikan) {
                    await this.fetchJurusans(this.form.pendidikan);
                } else {
                    this.jurusans = [];
                }

                if (kabId) {
                    await this.fetchKecamatans(kabId);
                } else {
                    this.kecamatans = [];
                }

                if (kecId) {
                    await Promise.all([
                        this.fetchDesas(kecId),
                        this.fetchKelurahans(kecId),
                    ]);
                } else {
                    this.desas = [];
                    this.kelurahans = [];
                }

                await this.$nextTick();
                this.form.kecamatan_id = kecId;
                this.form.kelurahan_id = kelId;
                this.form.desa_id = desId;
                this.form.id_jurusan = jurId;

                this.modalOpen = true;
            } catch (err) {
                window.siapAlert(err.message);
            }
        },

        async onKabupatenChange() {
            const kabId = String(this.form.kabupaten_id || '');
            this.form.kecamatan_id = '';
            this.form.desa_id = '';
            this.form.kelurahan_id = '';
            this.desas = [];
            this.kelurahans = [];
            if (kabId) {
                await this.fetchKecamatans(kabId);
            } else {
                this.kecamatans = [];
            }
        },

        async onKecamatanChange() {
            const kecId = String(this.form.kecamatan_id || '');
            this.form.desa_id = '';
            this.form.kelurahan_id = '';
            if (kecId) {
                await Promise.all([
                    this.fetchDesas(kecId),
                    this.fetchKelurahans(kecId),
                ]);
            } else {
                this.desas = [];
                this.kelurahans = [];
            }
        },

        async fetchKecamatans(kabupatenId) {
            this.kecamatans = preloadedKecamatans.filter(k => String(k.id_kabupaten) === String(kabupatenId));
            try {
                const res = await window.sipentakerFetch(`${endpoints.kecamatan}?kabupaten_id=${encodeURIComponent(kabupatenId)}`);
                if (Array.isArray(res.data)) {
                    this.kecamatans = res.data;
                }
            } catch (_) {}
        },

        async fetchDesas(kecamatanId) {
            this.desas = preloadedDesas.filter(d => String(d.id_kecamatan) === String(kecamatanId));
            try {
                const res = await window.sipentakerFetch(`${endpoints.desa}?kecamatan_id=${encodeURIComponent(kecamatanId)}`);
                if (Array.isArray(res.data)) {
                    this.desas = res.data;
                }
            } catch (_) {}
        },

        normalizeJurusanText(raw) {
            return String(raw || '').trim().replace(/\s+/g, ' ').toUpperCase();
        },

        hasExactJurusanMatch(raw) {
            const norm = this.normalizeJurusanText(raw);
            if (norm.length < 2 || norm === '-' || !this.form.pendidikan) return false;
            return this.jurusans.some(j => this.normalizeJurusanText(j.nama) === norm);
        },

        canQuickAddJurusan(raw) {
            const norm = this.normalizeJurusanText(raw);
            if (norm.length < 2 || norm === '-' || !this.form.pendidikan) return false;
            return !this.hasExactJurusanMatch(raw);
        },

        async quickAddJurusan(raw, onDone) {
            if (!this.canQuickAddJurusan(raw) && !this.hasExactJurusanMatch(raw)) return;
            this.addingJurusan = true;
            this.errorMsg = '';
            try {
                const res = await window.sipentakerFetch(endpoints.quickAddJurusan, {
                    method: 'POST',
                    body: {
                        pendidikan: this.form.pendidikan,
                        nama: raw,
                    },
                });
                const item = res.data;
                if (item && item.id) {
                    if (!preloadedJurusans.some(j => Number(j.id) === Number(item.id))) {
                        preloadedJurusans.push(item);
                        preloadedJurusans.sort((a, b) => a.nama.localeCompare(b.nama));
                    }
                    if (!this.jurusans.some(j => Number(j.id) === Number(item.id))) {
                        this.jurusans.push(item);
                        this.jurusans.sort((a, b) => a.nama.localeCompare(b.nama));
                    }
                    await this.$nextTick();
                    this.form.id_jurusan = String(item.id);
                }
                this.modalInfoMsg = res.message || 'Jurusan berhasil dipilih.';
                if (typeof onDone === 'function') onDone();
            } catch (err) {
                const firstErr = Object.values(err.errors || {})[0]?.[0];
                this.errorMsg = firstErr || err.message;
            } finally {
                this.addingJurusan = false;
            }
        },

        async onPendidikanChange() {
            this.form.id_jurusan = '';
            if (this.form.pendidikan) {
                await this.fetchJurusans(this.form.pendidikan);
            } else {
                this.jurusans = [];
            }
        },

        async fetchJurusans(pendidikan) {
            this.jurusans = preloadedJurusans.filter(j => String(j.pendidikan) === String(pendidikan));
            try {
                const res = await window.sipentakerFetch(`${endpoints.jurusan}?pendidikan=${encodeURIComponent(pendidikan)}`);
                if (Array.isArray(res.data)) {
                    this.jurusans = res.data;
                }
            } catch (_) {}
        },

        async fetchKelurahans(kecamatanId) {
            this.kelurahans = preloadedKelurahans.filter(k => String(k.id_kecamatan) === String(kecamatanId));
            try {
                const res = await window.sipentakerFetch(`${endpoints.kelurahan}?kecamatan_id=${encodeURIComponent(kecamatanId)}`);
                if (Array.isArray(res.data)) {
                    this.kelurahans = res.data;
                }
            } catch (_) {}
        },

        async submitForm() {
            this.saving = true;
            this.errorMsg = '';
            try {
                const isUpdate = Boolean(this.form.id);
                const payload = {
                    ...this.form,
                    kelurahan_id: this.form.kelurahan_id || null,
                    desa_id: this.form.desa_id || null,
                    id_jurusan: this.form.id_jurusan || null,
                };
                const res = await window.sipentakerFetch(endpoints.simpan, {
                    method: 'POST',
                    body: payload,
                });
                this.modalOpen = false;
                this.showToast(res.message || 'Data pencari kerja berhasil disimpan.');
                await this.loadTable(isUpdate ? this.meta.current_page : 1);
            } catch (err) {
                const firstErr = Object.values(err.errors || {})[0]?.[0];
                this.errorMsg = firstErr || err.message;
            } finally {
                this.saving = false;
            }
        },

        deletePekerja(id, nama) {
            window.siapConfirm({
                title: 'Hapus Data Pencari Kerja',
                message: `Hapus permanen data pencari kerja "${nama}"? Tindakan ini tidak dapat dibatalkan.`,
                confirmText: 'Ya, Hapus',
                onConfirm: async () => {
                    try {
                        const res = await window.sipentakerFetch(endpoints.hapus, {
                            method: 'POST',
                            body: { id },
                        });
                        this.showToast(res.message || 'Data pencari kerja berhasil dihapus.');
                        const nextPage = (this.rows.length <= 1 && this.meta.current_page > 1)
                            ? this.meta.current_page - 1
                            : this.meta.current_page;
                        await this.loadTable(nextPage);
                    } catch (err) {
                        window.siapAlert(err.message);
                    }
                },
            });
        }
    };
}
</script>
@endpush
