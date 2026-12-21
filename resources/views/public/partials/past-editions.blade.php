{{-- ASIC sebelumnya: foto dokumentasi, tema, dan tautan publikasi. Tautan diatur di Konten > Publikasi ASIC sebelumnya. --}}
@php
    $links = $pastPublications->groupBy(fn ($b) => trim(\Illuminate\Support\Str::before((string) $b->judul_id, ':')));
@endphp
<section id="past" class="scroll-mt-20 bg-white px-6 py-16 lg:px-16">
    <div class="mx-auto max-w-7xl">
        <h2 class="font-serif text-3xl font-semibold text-[#182820] sm:text-[40px]">{{ $V['past_title'] }}</h2>
        <p class="mt-3 max-w-3xl text-lg text-[#3b4a40]">{{ $V['past_lead'] }}</p>
        <div class="mt-8 grid gap-x-8 gap-y-14 md:grid-cols-3">
            @foreach(config('asic.editions', []) as $past)
                <article>
                    <img src="{{ asset('images/asic/editions/'.$past['photo']) }}" alt="{{ __('asic-landing.v2.alt_past', ['name' => $past['name']]) }}" class="aspect-[16/9] w-full object-cover" loading="lazy" decoding="async">
                    <h3 class="mt-5 text-xl font-bold text-[#0A4527]">{{ $past['name'] }}</h3>
                    <p class="mt-1 text-[15px] text-[#4F5D55]">{{ \App\Support\DateRange::format($past['start'], $past['end']) }}, {{ $past['place'] }}</p>
                    <p lang="en" class="mt-3 text-[16px] leading-snug text-[#182820]">{{ $past['theme'] }}</p>
                    @if($items = $links->get($past['name']))
                        <ul class="mt-5 border-b border-[#b9c6bd]">
                            @foreach($items as $item)
                                @php $label = trim(\Illuminate\Support\Str::after((string) $item->localized('judul'), ':')); @endphp
                                <li class="border-t border-[#b9c6bd]">
                                    <a @if($item->tautan) href="{{ $item->tautan }}" target="_blank" rel="noopener" @endif class="group flex items-start justify-between gap-3 py-3 text-[16px] font-bold leading-snug text-[#0A4527]"><span class="underline-offset-4 group-hover:underline">{{ $label }}</span>@if($item->tautan)<span class="material-symbols-outlined text-[20px]" aria-hidden="true">open_in_new</span>@endif</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
