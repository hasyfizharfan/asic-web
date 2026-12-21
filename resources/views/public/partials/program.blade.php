{{-- Susunan acara: satu kolom per tanggal, isinya jam mulai dan nama kegiatan (permintaan Bang, Des 2026). --}}
<section id="program" class="scroll-mt-20 bg-white px-6 py-16 lg:px-16">
    <div class="mx-auto max-w-7xl">
        <h2 class="font-serif text-3xl font-semibold text-[#182820] sm:text-[40px]">{{ $L['program_title'] }}</h2>
        <div class="mt-8 grid gap-x-10 gap-y-14 {{ match (min(3, $programDays->count())) { 1 => '', 2 => 'md:grid-cols-2', default => 'md:grid-cols-3' } }}">
            @foreach($programDays as $date => $items)
                @php $d = \Illuminate\Support\Carbon::parse($date)->locale($locale); @endphp
                <div>
                    <h3 class="flex items-center gap-4 text-[#0A4527]">
                        <span class="text-5xl font-bold leading-none tabular-nums">{{ $d->format('j') }}</span>
                        <span class="leading-tight"><span class="block text-xl font-bold">{{ $d->translatedFormat('l') }}</span><span class="block text-[16px] text-[#3b4a40]">{{ $d->translatedFormat('F Y') }}</span></span>
                    </h3>
                    <ol class="mt-5 border-b border-[#0A4527]">
                        @foreach($items as $item)
                            <li class="flex items-baseline gap-5 border-t border-[#0A4527] py-2.5 leading-snug">
                                <span class="w-14 shrink-0 text-lg font-bold tabular-nums text-[#0A4527]">{{ str_replace(':', $locale === 'id' ? '.' : ':', substr($item->waktu_mulai, 0, 5)) }}</span>
                                <span class="min-w-0 text-[17px] font-bold text-[#182820]">{{ $item->nama_kegiatan }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    </div>
</section>
