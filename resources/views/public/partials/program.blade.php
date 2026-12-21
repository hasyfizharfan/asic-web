{{-- Susunan acara: pilih hari di kiri, jadwalnya di kanan. Jeda (makan, istirahat) ditulis lebih kecil. --}}
@php
    $isBreak = fn ($item) => preg_match('/\b(break|lunch|coffee|istirahat|makan|ishoma)\b/i', $item->nama_kegiatan) === 1;
    $hm = fn (?string $time) => $time ? str_replace(':', $locale === 'id' ? '.' : ':', substr($time, 0, 5)) : null;
@endphp
<section id="program" class="scroll-mt-20 bg-white" x-data="{ day: 0 }">
    <div class="grid lg:grid-cols-12">
        <div class="relative overflow-hidden bg-[#041C12] px-6 py-16 text-white lg:col-span-4 lg:px-16 lg:py-24">
            <img src="{{ asset('images/asic/photos/audience.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-25" loading="lazy" decoding="async">
            <div class="relative lg:sticky lg:top-28">
                <h2 class="font-serif text-4xl font-semibold leading-[1.05] sm:text-5xl">{{ $L['program_title'] }}</h2>
                <div class="mt-10 grid grid-cols-3 gap-px lg:grid-cols-1" role="tablist" aria-label="{{ $L['program_title'] }}">
                    @foreach($programDays as $date => $items)
                        @php $d = \Illuminate\Support\Carbon::parse($date)->locale($locale); @endphp
                        <button type="button" role="tab" id="program-tab-{{ $loop->index }}" aria-controls="program-day-{{ $loop->index }}" @click="day = {{ $loop->index }}"
                            :aria-selected="(day === {{ $loop->index }}).toString()" :class="day === {{ $loop->index }} ? 'is-on' : ''"
                            class="asic-day {{ $loop->first ? 'is-on' : '' }} flex flex-col items-start gap-1 p-3 text-left sm:p-4 lg:flex-row lg:items-center lg:gap-5">
                            <span class="text-5xl font-bold leading-none tabular-nums lg:w-20 lg:text-7xl">{{ $d->format('j') }}</span>
                            <span class="leading-tight"><span class="block text-[17px] font-bold">{{ $d->translatedFormat('l') }}</span><span class="block text-[16px]">{{ $d->translatedFormat('F Y') }}</span></span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="px-6 py-14 lg:col-span-8 lg:min-h-[640px] lg:px-16 lg:py-24">
            @foreach($programDays as $date => $items)
                <ol x-show="day === {{ $loop->index }}" id="program-day-{{ $loop->index }}" role="tabpanel" aria-labelledby="program-tab-{{ $loop->index }}" class="asic-agenda" @if(! $loop->first) style="display: none;" @endif>
                    @foreach($items as $item)
                        @if($isBreak($item))
                            <li class="flex items-center gap-4 bg-[#F1F6F2] px-4 py-3 text-[16px] text-[#3b4a40] sm:px-6" style="--i: {{ $loop->index }}">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">restaurant</span><b>{{ $item->nama_kegiatan }}</b><span class="ml-auto tabular-nums">{{ $hm($item->waktu_mulai) }}@if($item->waktu_selesai)–{{ $hm($item->waktu_selesai) }}@endif</span>
                            </li>
                        @else
                            <li class="grid gap-x-8 gap-y-1 border-t-2 border-[#0A4527] py-6 sm:grid-cols-[150px_1fr]" style="--i: {{ $loop->index }}">
                                <p class="flex items-baseline gap-2 tabular-nums text-[#0A4527] sm:block"><span class="text-[34px] font-bold leading-none">{{ $hm($item->waktu_mulai) }}</span>@if($item->waktu_selesai)<span class="text-[16px] text-[#4F5D55] sm:mt-1 sm:block">{{ __('asic-landing.dates.until', ['time' => $hm($item->waktu_selesai)]) }}</span>@endif</p>
                                <div>
                                    <h3 class="text-2xl font-bold leading-tight text-[#182820]">{{ $item->nama_kegiatan }}</h3>
                                    @if($item->deskripsi)<p class="mt-1.5 text-[17px] leading-snug text-[#3b4a40]">{{ $item->deskripsi }}</p>@endif
                                    @if($item->lokasi)<p class="mt-2 flex items-center gap-1.5 text-[16px] text-[#4F5D55]"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">location_on</span>{{ $item->lokasi }}</p>@endif
                                </div>
                            </li>
                        @endif
                    @endforeach
                </ol>
            @endforeach
        </div>
    </div>
</section>
