@props([
    'name',
    'value' => '',
    'placeholder' => 'Pilih tanggal...',
    'disabledBind' => 'false',
])

<div x-data="sipentakerDatePicker({ value: @js($value) })"
     x-modelable="value"
     {{ $attributes }}
     @click.away="open = false"
     @keydown.escape.window="open = false"
     class="relative w-full">
    <input type="hidden" name="{{ $name }}" :value="value" :disabled="{{ $disabledBind }}">

    <div @click="toggle()"
         class="relative w-full cursor-pointer select-none">
        <input type="text"
               readonly
               :value="displayValue"
               placeholder="{{ $placeholder }}"
               class="w-full h-[38px] rounded-lg border-[1.5px] border-slate-300 bg-white pl-3 pr-9 text-[13.5px] text-slate-800 cursor-pointer select-none focus:border-blue-600 focus:ring-3 focus:ring-blue-600/15 focus:outline-none">
        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
        </span>
    </div>

    <div x-show="open"
         x-cloak
         x-transition.opacity.duration.120ms
         class="absolute left-0 z-50 mt-1.5 w-72 rounded-2xl bg-white p-3.5 shadow-xl ring-1 ring-slate-200">
        {{-- Header --}}
        <div class="flex items-center justify-between gap-1 mb-3">
            <button type="button" @click.stop="prevMonth()"
                    class="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer" title="Bulan Sebelumnya">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </button>

            <div class="flex items-center gap-1">
                <select x-model.number="viewMonth" @click.stop
                        class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-bold text-slate-800 focus:outline-none">
                    <template x-for="(mName, idx) in monthNames" :key="idx">
                        <option :value="idx" x-text="mName" :selected="idx === viewMonth"></option>
                    </template>
                </select>
                <select x-model.number="viewYear" @click.stop
                        class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-bold text-slate-800 focus:outline-none">
                    <template x-for="yr in yearOptions" :key="yr">
                        <option :value="yr" x-text="yr" :selected="yr === viewYear"></option>
                    </template>
                </select>
            </div>

            <button type="button" @click.stop="nextMonth()"
                    class="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer" title="Bulan Berikutnya">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>

        {{-- Day Headers --}}
        <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-bold text-slate-400 mb-1">
            <template x-for="dh in dayHeaders" :key="dh">
                <div x-text="dh"></div>
            </template>
        </div>

        {{-- Days Grid --}}
        <div class="grid grid-cols-7 gap-1 text-center text-xs">
            <template x-for="cell in daysGrid" :key="cell.key">
                <div>
                    <template x-if="!cell.empty">
                        <button type="button"
                                @click.stop="selectDate(cell.iso)"
                                :class="cell.isSelected
                                    ? 'bg-blue-600 text-white font-bold shadow-xs'
                                    : (cell.isToday ? 'bg-blue-50 text-blue-700 font-bold ring-1 ring-blue-300' : 'text-slate-700 hover:bg-slate-100')"
                                class="w-8 h-8 rounded-lg flex items-center justify-center mx-auto transition cursor-pointer"
                                x-text="cell.day">
                        </button>
                    </template>
                </div>
            </template>
        </div>

        {{-- Footer --}}
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between">
            <button type="button" @click.stop="selectToday()"
                    class="text-xs font-bold text-blue-600 hover:text-blue-800 cursor-pointer">
                Hari Ini
            </button>
            <button type="button" @click.stop="open = false"
                    class="text-xs font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>
