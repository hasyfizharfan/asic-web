{{-- Tanggal penting: agenda yang sedang berjalan ditonjolkan, lalu linimasa dengan penanda posisi hari ini. --}}
@php
    $T = trans('asic-landing.dates');
    $line = \App\Support\DateTimeline::build($importantDates);
    $focus = $line['focus'];
    $split = fn ($d) => \App\Support\DateTimeline::split((string) $d->localized('label'));
    [$focusGroup, $focusLabel] = $focus ? $split($focus['date']) : [null, null];
    $range = fn ($d) => \App\Support\DateRange::format($d->tanggal_mulai, $d->tanggal_selesai);
@endphp
<section id="dates" class="scroll-mt-20 px-6 py-24 text-[#182820] lg:px-16">
    <div class="mx-auto max-w-7xl">
        <div class="grid gap-10 lg:grid-cols-12 lg:items-end">
            <h2 class="font-serif text-4xl font-semibold leading-[1.05] sm:text-6xl lg:col-span-5">{{ __('asic-public.important_dates') }}</h2>
            @if($focus)
                <div class="flex flex-col gap-5 rounded-[24px] bg-[#E9B41A] p-6 text-[#041C12] sm:flex-row sm:items-center sm:justify-between sm:p-8 lg:col-span-7">
                    <div>
                        <p class="text-[17px] font-bold">{{ $focus['state'] === 'current' ? $T['now_open'] : $T['up_next'] }}</p>
                        <p class="mt-1 text-3xl font-bold leading-tight">{{ $focusLabel }}</p>
                        <p class="mt-1 text-[17px]">@if($focusGroup){{ $focusGroup }}, @endif{{ $range($focus['date']) }}</p>
                    </div>
                    <p class="shrink-0 sm:text-right">
                        @if($focus['days'] > 0)
                            <span class="block text-6xl font-bold leading-none tabular-nums sm:text-7xl">{{ $focus['days'] }}</span>
                            <span class="text-[17px] font-bold">{{ $focus['state'] === 'current' ? $T['days_left'] : ($focus['date']->tanggal_selesai ? $T['days_to_open'] : $T['days_to_go']) }}</span>
                        @else
                            <span class="block text-4xl font-bold leading-none">{{ $T['last_day'] }}</span>
                        @endif
                    </p>
                </div>
            @endif
        </div>

        <ol class="asic-line mt-16 lg:mt-28" style="--n: {{ count($line['items']) }}" data-reveal>
            @foreach($line['items'] as $item)
                <li class="asic-line__item is-{{ $item['state'] }}" style="--i: {{ $loop->index }}; --fill: {{ $item['fill'] }}">
                    <span class="asic-line__track" aria-hidden="true"><span></span></span>
                    @if($item['marker'] !== null)
                        <span class="asic-line__today"><span class="asic-line__flag">{{ $T['you_are_here'] }}<b>{{ \App\Support\DateRange::format($line['today']) }}</b></span></span>
                    @endif
                    <span class="asic-line__node" aria-hidden="true"></span>
                    @php $title = $split($item['dates'][0])[0]; @endphp
                    <div class="asic-line__body">
                        @if($title)<p class="text-[21px] font-bold leading-tight">{{ $title }}</p>@endif
                        @foreach($item['dates'] as $date)
                            <p class="{{ $title ? 'mt-3 text-[17px]' : 'text-[19px]' }} font-bold leading-tight">{{ $split($date)[1] }}</p>
                            <p class="mt-1 text-[16px] leading-snug">{{ $range($date) }}</p>
                        @endforeach
                        @if($item['state'] === 'past')<p class="mt-2 text-[15px]">{{ __('asic-landing.sec.passed') }}</p>@endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>
