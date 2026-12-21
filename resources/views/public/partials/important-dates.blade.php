{{-- Tanggal penting: agenda yang sedang berjalan ditonjolkan, lalu linimasa dengan penanda posisi hari ini. --}}
@php
    $short = fn ($d) => \App\Support\DateRange::short($d->tanggal_mulai, $d->tanggal_selesai);
    $T = trans('asic-landing.dates');
    $line = \App\Support\DateTimeline::build($importantDates);
    $focus = $line['focus'];
    $split = fn ($d) => \App\Support\DateTimeline::split((string) $d->localized('label'));
    [$focusGroup, $focusLabel] = $focus ? $split($focus['date']) : [null, null];
    $range = fn ($d) => \App\Support\DateRange::format($d->tanggal_mulai, $d->tanggal_selesai);
@endphp
<section id="dates" class="scroll-mt-20 px-6 py-16 text-[#182820] lg:px-16" x-data="{ all: false }">
    <div class="mx-auto max-w-7xl">
        <div class="grid gap-6 lg:grid-cols-12 lg:items-center">
            <h2 class="font-serif text-3xl font-semibold leading-tight sm:text-[40px] lg:col-span-5">{{ __('asic-public.important_dates') }}</h2>
            @if($focus)
                <div class="flex flex-col gap-4 rounded-[22px] bg-[#E9B41A] px-6 py-5 text-[#041C12] sm:flex-row sm:items-center sm:justify-between lg:col-span-7">
                    <div>
                        <p class="text-[15px] font-bold">{{ $focus['state'] === 'current' ? $T['now_open'] : $T['up_next'] }}</p>
                        <p class="text-2xl font-bold leading-tight">{{ $focusLabel }}</p>
                        <p class="mt-0.5 text-[15px]">@if($focusGroup){{ $focusGroup }}, @endif{{ $short($focus['date']) }}</p>
                    </div>
                    <p class="shrink-0 sm:text-right">
                        @if($focus['days'] > 0)
                            <span class="block text-5xl font-bold leading-none tabular-nums">{{ $focus['days'] }}</span>
                            <span class="text-[15px] font-bold">{{ $focus['state'] === 'current' ? $T['days_left'] : ($focus['date']->tanggal_selesai ? $T['days_to_open'] : $T['days_to_go']) }}</span>
                        @else
                            <span class="block text-4xl font-bold leading-none">{{ $T['last_day'] }}</span>
                        @endif
                    </p>
                </div>
            @endif
        </div>

        <ol class="asic-line mt-10 lg:mt-20" style="--n: {{ count($line['items']) }}" data-reveal>
            @foreach($line['items'] as $item)
                <li class="asic-line__item is-{{ $item['state'] }}" style="--i: {{ $loop->index }}; --fill: {{ $item['fill'] }}">
                    <span class="asic-line__track" aria-hidden="true"><span></span></span>
                    @if($item['marker'] !== null)
                        <span class="asic-line__today"><span class="asic-line__flag">{{ $T['you_are_here'] }}<b>{{ \App\Support\DateRange::format($line['today']) }}</b></span></span>
                    @endif
                    <span class="asic-line__node" aria-hidden="true"></span>
                    @php $title = $split($item['dates'][0])[0]; $rest = array_slice($item['dates'], 1); @endphp
                    <div class="asic-line__body">
                        @if($title)<p class="text-[17px] font-bold leading-tight">{{ $title }}</p>@endif
                        <p class="{{ $title ? 'mt-1.5 text-[15px]' : 'text-[17px] font-bold' }} leading-snug">{{ $split($item['dates'][0])[1] }}</p>
                        <p class="mt-0.5 text-[15px] font-bold leading-snug">{{ $short($item['dates'][0]) }}</p>
                        @if($rest)
                            <div class="asic-reveal" :class="all ? 'is-open' : ''"><div>
                                @foreach($rest as $date)
                                    <p class="mt-3 text-[15px] leading-snug">{{ $split($date)[1] }}</p>
                                    <p class="mt-0.5 text-[15px] font-bold leading-snug">{{ $short($date) }}</p>
                                @endforeach
                            </div></div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
        @if(collect($line['items'])->contains(fn ($i) => count($i['dates']) > 1))
            <button type="button" @click="all = !all" :aria-expanded="all.toString()" class="mt-7 inline-flex items-center gap-1.5 text-[15px] font-bold text-[#0A4527] underline underline-offset-4 hover:no-underline"><span x-text="all ? @js($T['show_less']) : @js($T['show_all'])">{{ $T['show_all'] }}</span></button>
        @endif
    </div>
</section>
