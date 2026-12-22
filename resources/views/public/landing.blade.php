@extends('layouts.public', ['title' => __('asic-landing.title')])

@section('content')
@php
    $L = trans('asic-landing.sec');
    $V = trans('asic-landing.v2');
    $locale = app()->getLocale();
    $heroDates = $event ? \App\Support\DateRange::format($event->tanggal_mulai, $event->tanggal_selesai) : __('asic-landing.hero_info.dates_default');
    $scopes = config('abstract-scopes', []);
    $scopeText = $scopeBlocks->mapWithKeys(fn ($b) => [mb_strtolower((string) $b->localized('judul')) => $b])->all();
    $initials = fn (string $name) => collect(preg_split('/\s+/', trim(preg_replace('/\b(Prof|Dr|Assoc|Ir|M\.?Sc|Ph\.?D)\.?/i', '', $name))))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $photo = fn (string $name) => asset('images/asic/photos/'.$name.'.jpg');
    $hasFees = ! empty($feeCards);
    $currencies = collect($feeCards)->flatMap(fn ($cards) => collect($cards)->flatMap(fn ($byCurrency) => array_keys($byCurrency)))->unique()->sort()->values()->all();
    $firstCurrency = in_array('IDR', $currencies, true) ? 'IDR' : ($currencies[0] ?? 'IDR');
    $modes = array_keys($feeCards);
    $edition = fn (string $name) => asset('images/asic/editions/'.$name.'.jpg');
@endphp

{{-- HERO (Figma "Conference hero") --}}
<header id="top" class="relative flex min-h-svh flex-col overflow-hidden bg-[#041C12] text-white">
    <img src="{{ $edition('hero-2024') }}" alt="" class="pointer-events-none absolute inset-0 h-full w-full object-cover object-bottom" fetchpriority="high">
    <div class="absolute inset-0 bg-[#041C12]/45" aria-hidden="true"></div>
    <div class="absolute inset-0 bg-gradient-to-r from-[#041C12]/90 via-[#041C12]/60 to-transparent" aria-hidden="true"></div>
    <div class="absolute inset-x-0 bottom-0 h-[45%] bg-gradient-to-t from-[#041C12] from-15% via-[#041C12]/80 via-45% to-transparent" aria-hidden="true"></div>
    <div class="asic-fibers" data-ghost-fibers aria-hidden="true"></div>

    @include('public.partials.navbar', ['overlay' => true])

    <div class="relative z-10 flex flex-1 flex-col justify-center px-6 pb-10 pt-32 lg:px-16 lg:pt-36">
        <h1 lang="en" class="max-w-[900px] font-serif text-[40px] font-semibold leading-[1.04] tracking-[-1px] sm:text-6xl lg:text-[76px] lg:tracking-[-2px]">
            {{-- Judul acara selalu bahasa Inggris, apa pun bahasa halamannya --}}
            <span class="sr-only">Agrifood System International Conference</span>
            @php $c = 0; @endphp
            <span aria-hidden="true">@foreach(explode(' ', 'Agrifood System International Conference') as $word)<span class="asic-type__word">@foreach(str_split($word) as $char)<span style="--c: {{ $c++ }}">{{ $char }}</span>@endforeach</span>{{ ' ' }}@endforeach</span>
        </h1>
        <p class="asic-after mt-6 max-w-[560px] text-base leading-relaxed text-white/90 sm:text-lg">{{ __('asic-landing.hero_lead') }} {{ $L['organized_by'] }}</p>
        <ul class="asic-after mt-7 flex flex-col gap-x-10 gap-y-2 text-lg font-bold sm:flex-row sm:text-xl">
            <li class="flex items-center gap-3"><span class="material-symbols-outlined text-[24px] text-[#E9B41A]" aria-hidden="true">calendar_month</span>{{ $heroDates }}</li>
            <li class="flex items-center gap-3"><span class="material-symbols-outlined text-[24px] text-[#E9B41A]" aria-hidden="true">location_on</span>Padang, Indonesia</li>
        </ul>
        <a href="{{ route('auth.participant.register') }}" data-expand class="asic-after mt-10 inline-flex w-fit items-center gap-3 rounded-full bg-[#E9B41A] px-7 py-3.5 text-[16px] font-bold text-[#041C12] transition-colors hover:bg-white">{{ __('asic-landing.btn_register') }}<span class="material-symbols-outlined asic-arrow text-[20px]" aria-hidden="true">arrow_forward</span></a>
    </div>

    @if($asic['countdown_target'])
        <div class="relative z-10 px-6 pb-8 pt-2 text-center" x-data="{
            target: @js($asic['countdown_target']), d: 0, h: 0, m: 0, s: 0, done: false,
            tick() { const diff = new Date(this.target) - new Date(); if (diff <= 0) { this.done = true; return; }
                this.d = Math.floor(diff / 864e5); this.h = Math.floor(diff / 36e5) % 24; this.m = Math.floor(diff / 6e4) % 60; this.s = Math.floor(diff / 1e3) % 60; },
            init() { this.tick(); setInterval(() => this.tick(), 1000); }
        }">
            <p class="text-[15px] font-bold text-white/85" x-text="done ? @js($L['countdown_done']) : @js($L['countdown_title'])">{{ $L['countdown_title'] }}</p>
            <div x-show="!done" class="mt-3 flex justify-center gap-2.5 sm:gap-3.5" aria-live="off">
                @foreach(['d' => 'days', 'h' => 'hours', 'm' => 'minutes', 's' => 'seconds'] as $k => $label)
                    <div>
                        {{-- Kartu lipat: angka baru membalik turun setiap berubah --}}
                        <div class="asic-flip"><template x-for="v in [String({{ $k }}).padStart(2, '0')]" :key="v"><span class="asic-flip__num" x-text="v"></span></template></div>
                        <span class="mt-1.5 block text-[13px] text-white/80">{{ $L['cd'][$label] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</header>

{{-- TENTANG --}}
<section id="about" class="scroll-mt-24 px-6 py-16 lg:px-16">
    <div class="mx-auto grid max-w-7xl items-center gap-14 lg:grid-cols-12">
        <div class="lg:col-span-6">
            <h2 class="font-serif text-3xl font-semibold leading-[1.1] text-[#182820] sm:text-[40px]">{{ __('asic-landing.about_title') }}</h2>
            <div class="mt-6 space-y-4 text-[16px] leading-relaxed text-[#3b4a40]">
                @forelse($aboutBlocks as $block)
                    <p>{!! nl2br(e($block->localized('isi'))) !!}</p>
                @empty
                    <p>{{ $L['about_default'] }}</p>
                @endforelse
            </div>
            <dl class="mt-10 grid grid-cols-2 gap-6 sm:grid-cols-4">
                @foreach([['4th', $V['stat_edition']], [count($scopes), $V['stat_scopes']], [max($speakers->count(), config('asic.planned_speakers')), $V['stat_speakers']], [$event?->tanggal_mulai && $event?->tanggal_selesai ? (int) \Illuminate\Support\Carbon::parse($event->tanggal_mulai)->diffInDays($event->tanggal_selesai) + 1 : '—', $V['stat_days']]] as [$num, $label])
                    <div><dt class="sr-only">{{ $label }}</dt><dd><span class="block font-serif text-3xl font-semibold text-[#0A4527]">{{ $num }}</span><span class="mt-1 block text-sm text-[#4F5D55]">{{ $label }}</span></dd></div>
                @endforeach
            </dl>
        </div>
        <div class="relative lg:col-span-6">
            <img src="{{ $edition('2024-talk') }}" alt="{{ __('asic-landing.v2.alt_past', ['name' => '3rd ASIC 2024']) }}" class="h-[320px] w-full rounded-2xl object-cover shadow-xl sm:h-[420px]" loading="lazy" decoding="async">
            <div class="absolute -bottom-8 -left-4 hidden w-56 overflow-hidden rounded-3xl border-[6px] border-[#F7FAF8] shadow-xl sm:block">
                <img src="{{ $photo('scope-pb') }}" alt="{{ $V['alt_lab'] }}" class="h-44 w-full object-cover" loading="lazy" decoding="async">
            </div>
            <div class="absolute right-4 top-4 rounded-2xl bg-white/95 p-4 shadow-lg backdrop-blur">
                <p class="text-xs font-bold uppercase tracking-wider text-[#0F6238]">{{ $L['history'] }}</p>
                <ol class="mt-2 flex gap-3 text-center">
                    @foreach(['1st' => '2018', '2nd' => '2022', '3rd' => '2024', '4th' => '2027'] as $ed => $year)
                        <li><span class="block font-serif text-lg font-semibold {{ $loop->last ? 'text-[#0A4527]' : 'text-[#6b7a70]' }}">{{ $ed }}</span><span class="text-xs text-[#4F5D55]">{{ $year }}</span></li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</section>

@include('public.partials.theme-expand')

{{-- CALL FOR ABSTRACTS (bento) --}}
<section id="cfa" class="scroll-mt-24 px-6 py-16 lg:px-16">
    <div class="mx-auto max-w-7xl">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <h2 class="font-serif text-3xl font-semibold text-[#182820] sm:text-[40px]">{{ __('asic-landing.themes_title') }}</h2>
                <p class="mt-3 text-[16px] text-[#3b4a40]">{{ $L['cfa_lead'] }}</p>
            </div>
            @if($hasDownloads)
                <a href="{{ route('public.downloads') }}" class="inline-flex items-center gap-2 rounded-full px-5 py-3 text-[15px] font-bold text-[#0A4527] ring-1 ring-[#0A4527] hover:bg-[#E2ECE5]"><span class="material-symbols-outlined text-[20px]">download</span>{{ $L['templates'] }}</a>
            @endif
        </div>
        {{-- Enam petak tema, masing-masing dengan foto bidangnya --}}
        <ul class="mt-10 grid gap-1.5 overflow-hidden rounded-2xl sm:grid-cols-2 lg:grid-cols-3">
            @foreach($scopes as $code => $name)
                @php $extra = $scopeText[mb_strtolower($name)] ?? null; @endphp
                <li class="group relative flex min-h-[200px] items-end overflow-hidden bg-[#06291A] sm:min-h-[215px]">
                    <img src="{{ $photo('scope-'.strtolower($code)) }}" alt="" width="760" height="570" class="absolute inset-0 h-full w-full object-cover transition duration-700 ease-out group-hover:scale-[1.04]" loading="lazy" decoding="async">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#04170d] via-[#04170d]/60 via-45% to-transparent" aria-hidden="true"></div>
                    <span class="absolute left-5 top-0 rounded-b-md bg-[#E9B41A] px-2.5 pb-1.5 pt-3 text-base font-bold leading-none text-[#06291A]">{{ $code }}</span>
                    <div class="relative p-5 text-white">
                        <h3 class="text-[19px] font-bold leading-tight">{{ $name }}</h3>
                        @if($extra?->localized('isi'))<p class="mt-1.5 text-[15px] leading-snug text-white/90">{{ $extra->localized('isi') }}</p>@endif
                    </div>
                </li>
            @endforeach
        </ul>
        @php $otherScopes = $scopeBlocks->reject(fn ($b) => in_array(mb_strtolower((string) $b->localized('judul')), array_map('mb_strtolower', $scopes), true)); @endphp
        @if($otherScopes->isNotEmpty())
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                @foreach($otherScopes as $block)
                    <article class="rounded-2xl bg-white p-6 ring-1 ring-[#dce4da]"><h3 class="text-lg font-bold text-[#182820]">{{ $block->localized('judul') }}</h3>@if($block->localized('isi'))<p class="mt-2 text-[#4F5D55]">{!! nl2br(e($block->localized('isi'))) !!}</p>@endif</article>
                @endforeach
            </div>
        @endif
        @include('public.partials.presentation-types', ['guides' => $guideBlocks->keyBy('section')])
    </div>
</section>

{{-- PEMBICARA --}}
@if($speakers->isNotEmpty())
<section id="speakers" class="scroll-mt-24 bg-[#06291A] px-6 py-12 text-white lg:px-16">
    <div class="mx-auto max-w-7xl">
        <h2 class="font-serif text-3xl font-semibold sm:text-[40px]">{{ $L['speakers_title'] }}</h2>
        <ul class="mt-8 grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-5">
            @foreach($speakers as $speaker)
                <li>
                    <div class="aspect-[3/2] overflow-hidden rounded-[12px] bg-[#0F6238]">
                        @if($speaker->foto)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($speaker->foto) }}" alt="{{ $speaker->nama_speaker }}" class="h-full w-full object-cover object-[center_20%]" loading="lazy" decoding="async">
                        @else
                            {{-- Bingkai siluet sampai foto resmi diunggah di Konten > Pembicara --}}
                            <svg viewBox="0 10 200 140" class="h-full w-full" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><path d="M0 0h200v150H0z" fill="#0F6238"/><path d="M0 150 200 40v110z" fill="#0A4527"/><circle cx="100" cy="66" r="27" fill="#C6D9CC"/><path d="M46 150c2-32 24-48 54-48s52 16 54 48z" fill="#C6D9CC"/></svg>
                        @endif
                    </div>
                    <h3 class="mt-3 text-[17px] font-bold leading-tight">{{ $speaker->nama_speaker }}</h3>
                    <p class="mt-1 text-[14px] font-bold leading-snug text-[#E9B41A]">{{ collect([$speaker->institusi, str_contains((string) $speaker->institusi, (string) $speaker->negara) ? null : $speaker->negara])->filter()->implode(', ') }}</p>
                    @if($speaker->deskripsi)<p class="mt-1.5 text-[14px] leading-snug text-white/85">{{ $speaker->deskripsi }}</p>@endif
                </li>
            @endforeach
        </ul>
        @if(($more = config('asic.planned_speakers') - $speakers->count()) > 0)<p class="mt-6 text-[16px] text-white/85">{{ __('asic-landing.v2.speakers_more', ['n' => $more]) }}</p>@endif
    </div>
</section>
@endif

@if($importantDates->isNotEmpty())
@include('public.partials.important-dates')
@endif

@if($programDays->isNotEmpty())
@include('public.partials.program')
@endif

{{-- BIAYA (kartu harga) --}}
<section id="fees" class="relative scroll-mt-14 overflow-hidden bg-[#06291A] px-6 py-10 xl:pt-12 text-white lg:px-16"
         x-data="{ mode: @js($modes[0] ?? 'Luring'), cur: @js($firstCurrency) }">
    <div class="relative mx-auto max-w-7xl">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div>
                <h2 class="font-serif text-3xl font-semibold sm:text-[40px]">{{ __('asic-landing.fees_title') }}</h2>
                <p class="mt-1.5 max-w-2xl text-[15px] text-white/80">{{ $V['fees_lead'] }}</p>
            </div>
            @if($hasFees)
                <div class="flex flex-wrap gap-3">
                    @if(count($modes) > 1)
                        <div class="inline-flex rounded-full bg-white/10 p-1 ring-1 ring-white/15" role="group" aria-label="{{ $L['fee_mode'] }}">
                            @foreach($modes as $m)
                                <button type="button" @click="mode = @js($m)" :aria-pressed="(mode === @js($m)).toString()" :class="mode === @js($m) ? 'bg-white text-[#06291A]' : 'text-white/80 hover:text-white'" class="rounded-full px-4 py-2 text-sm font-bold transition">{{ $L['mode'][$m] ?? $m }}</button>
                            @endforeach
                        </div>
                    @endif
                    @if(count($currencies) > 1)
                        <div class="inline-flex rounded-full bg-white/10 p-1 ring-1 ring-white/15" role="group" aria-label="{{ $V['currency'] }}">
                            @foreach($currencies as $c)
                                <button type="button" @click="cur = @js($c)" :aria-pressed="(cur === @js($c)).toString()" :class="cur === @js($c) ? 'bg-[#E9B41A] text-[#06291A]' : 'text-white/80 hover:text-white'" class="rounded-full px-4 py-2 text-sm font-bold transition">{{ $c }} <span class="font-normal opacity-80">· {{ $c === 'IDR' ? $V['domestic'] : $V['international'] }}</span></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>

        @if(! $hasFees)
            <p class="mt-10 rounded-[16px] bg-white/10 p-6 text-white/80">{{ __('asic-public.fees_not_announced') }}</p>
        @else
            @php
                // Angka yang berputar saat mata uang diganti (resources/js/roll.js). $values = [mata uang => teks].
                $roll = fn (array $values) => new \Illuminate\Support\HtmlString('<span x-roll="cur" data-values="'.e(json_encode($values, JSON_UNESCAPED_UNICODE)).'">'.e($values[$firstCurrency] ?? '').'</span>');
                // Bagian yang hanya ada pada sebagian mata uang ikut disembunyikan.
                $only = fn (array $values) => count($values) === count($currencies) ? '' : new \Illuminate\Support\HtmlString('x-show="'.e(json_encode(array_keys($values))).'.includes(cur)"'.(isset($values[$firstCurrency]) ? '' : ' style="display: none;"'));
            @endphp
            @foreach($feeCards as $m => $cards)
                <div x-show="mode === @js($m)" @if($m !== $modes[0]) style="display: none;" @endif class="asic-fees mt-7 grid gap-4 md:grid-cols-2 {{ count($cards) > 2 ? 'xl:grid-cols-4' : 'xl:grid-cols-3' }}">
                    @foreach($cards as $key => $byCurrency)
                        @php
                            $main = $loop->first;
                            $card = $byCurrency[$firstCurrency] ?? reset($byCurrency);
                            $now = $card['current'];
                            [$title, $desc] = $V['card'][$key];
                            $line = $main ? 'border-[#06291A]/25' : 'border-[#dce4da]';
                            $pick = fn (\Closure $value) => array_filter(array_map($value, $byCurrency));
                            $was = $pick(fn ($c) => $c['was']);
                            $rows = collect($byCurrency)->flatMap(fn ($c) => array_column($c['others'], 'name'))->unique()
                                ->map(fn ($name) => [__('asic-landing.v2.period_price', ['name' => $name]), $pick(fn ($c) => collect($c['others'])->firstWhere('name', $name)['base'] ?? null)])
                                ->concat(collect(['proceedings' => 'pub_extra', 'journal' => 'journal_extra'])->map(fn ($label, $field) => [$V[$label], $pick(fn ($c) => $c['current'][$field] ? '+ '.$c['current'][$field] : null)])->values())
                                ->filter(fn ($row) => $row[1]);
                        @endphp
                        <article style="--i: {{ $loop->index }}" {{ $only($byCurrency) }} class="flex flex-col rounded-[22px] p-5 {{ $main ? 'bg-[#E9B41A] text-[#06291A]' : 'bg-white text-[#182820]' }}">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-lg font-bold leading-tight">{{ $title }}</h3>
                                @unless($now['free'])<span class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-0.5 text-[12px] font-bold {{ $main ? 'bg-[#06291A] text-white' : 'bg-[#E2ECE5] text-[#0A4527]' }}">{{ $card['flat'] ? $V['flat'] : $now['name'] }}</span>@endunless
                            </div>
                            <p class="mt-1 text-[14px] leading-snug">{{ $desc }}</p>
                            <p class="mt-2.5 h-5 text-[16px] font-bold leading-5 tabular-nums {{ $main ? 'text-[#06291A]/75' : 'text-[#5b6a60]' }}">@if($was)<span {{ $only($was) }}><span class="sr-only">{{ $V['normal_price'] }} </span><s class="asic-was">{{ $roll($was) }}</s></span>@endif</p>
                            <p class="mt-0.5 whitespace-nowrap text-[34px] font-bold leading-none tabular-nums tracking-tight">{{ $roll(array_map(fn ($c) => $c['current']['free'] ? $V['free'] : $c['current']['base'], $byCurrency)) }}</p>
                            @if(! $card['flat'] && ! $now['free'] && $now['until'])<p class="mt-1.5 text-[14px]">{{ $V['until'] }} {{ \App\Support\DateRange::short($now['until']) }}</p>@endif
                            <ul class="mb-5 mt-4 text-[14px]">
                                @foreach($rows as [$label, $values])
                                    <li {{ $only($values) }}><span class="flex justify-between gap-3 border-t py-2 {{ $line }}"><span>{{ $label }}</span><b class="whitespace-nowrap tabular-nums">{{ $roll($values) }}</b></span></li>
                                @endforeach
                            </ul>
                            <a href="{{ route('auth.participant.register') }}" data-expand class="mt-auto inline-flex h-10 items-center justify-center gap-2 rounded-full text-[15px] font-bold transition {{ $main ? 'bg-[#06291A] text-white hover:bg-[#0A4527]' : 'bg-[#0A4527] text-white hover:bg-[#0F6238]' }}">{{ __('asic-landing.btn_register') }}</a>
                        </article>
                    @endforeach
                    <article style="--i: {{ count($cards) }}" class="rounded-[22px] bg-white/[0.08] p-5">
                        <h3 class="text-lg font-bold leading-tight">{{ $V['included'] }}</h3>
                        <ul class="mt-3 space-y-2 text-[15px] leading-snug">
                            @foreach($V['includes'][$m] as $item)<li class="flex gap-2"><span class="material-symbols-outlined text-[19px] text-[#E9B41A]" aria-hidden="true">check</span>{{ $item }}</li>@endforeach
                        </ul>
                    </article>
                </div>
            @endforeach
        @endif
        {{-- Keterangan field trip: tarif diisi Bendahara di menu Tarif > Layanan tambahan --}}
        <article class="mt-4 flex flex-col gap-x-6 gap-y-1 rounded-[16px] bg-white px-5 py-4 text-[#182820] sm:flex-row sm:items-center">
            <h3 class="flex shrink-0 items-center gap-2 text-lg font-bold"><span class="material-symbols-outlined text-[22px] text-[#0A4527]" aria-hidden="true">directions_bus</span>{{ __('asic-landing.hero_info.field_trip') }}</h3>
            <p class="flex-1 text-[15px] leading-snug text-[#3b4a40]">{{ $V['fee_trip_desc'] }}</p>
            @forelse($tripPrices as $c => $price)
                <p @if(count($tripPrices) > 1) x-show="cur === @js($c)" @if($c !== $firstCurrency) style="display: none;" @endif @endif class="shrink-0 text-xl font-bold tabular-nums text-[#0A4527]">+ {{ $price }}</p>
            @empty
                <p class="shrink-0 text-[15px] font-bold text-[#7a5d00]">{{ $V['fee_trip_soon'] }}</p>
            @endforelse
        </article>
    </div>
</section>

{{-- PUBLIKASI & FASILITAS --}}
@if($publicationBlocks->isNotEmpty() || $facilityBlocks->isNotEmpty())
<section id="publication" class="scroll-mt-24 px-6 py-16 lg:px-16">
    <div class="mx-auto grid max-w-7xl gap-12 lg:grid-cols-2">
        @if($publicationBlocks->isNotEmpty())
            <div>
                <h2 class="font-serif text-3xl font-semibold text-[#182820]">{{ $L['publication_title'] }}</h2>
                <ul class="mt-8 border-b border-[#b9c6bd]">
                    @foreach($publicationBlocks as $block)
                        <li class="border-t border-[#b9c6bd] py-5">
                            <h3 class="text-xl font-bold leading-snug text-[#182820]">@if($block->tautan)<a href="{{ $block->tautan }}" target="_blank" rel="noopener" class="text-[#0A4527] underline decoration-2 underline-offset-4 hover:no-underline">{{ $block->localized('judul') }}</a>@else{{ $block->localized('judul') }}@endif</h3>
                            @if($block->localized('isi'))<p class="mt-1 text-[16px] text-[#3b4a40]">{{ $block->localized('isi') }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if($facilityBlocks->isNotEmpty())
            <div>
                <h2 class="font-serif text-3xl font-semibold text-[#182820]">{{ $L['facilities_title'] }}</h2>
                <div class="mt-8 grid gap-4 sm:grid-cols-2">
                    @foreach($facilityBlocks as $block)
                        <article class="rounded-2xl p-6 {{ $loop->first ? 'bg-[#0A4527] text-white' : 'bg-white ring-1 ring-[#dce4da]' }}">
                            <span class="material-symbols-outlined text-[28px] {{ $loop->first ? 'text-[#E9B41A]' : 'text-[#0F6238]' }}">{{ $loop->first ? 'apartment' : 'videocam' }}</span>
                            <h3 class="mt-3 text-lg font-bold">{{ $block->localized('judul') }}</h3>
                            <p class="mt-2 text-sm leading-relaxed {{ $loop->first ? 'text-white/85' : 'text-[#3b4a40]' }}">{!! nl2br(e($block->localized('isi'))) !!}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endif

@include('public.partials.past-editions')

{{-- VENUE & FIELD TRIP --}}
<section id="venue" class="scroll-mt-24 px-6 pb-16 lg:px-16 {{ ($publicationBlocks->isEmpty() && $facilityBlocks->isEmpty()) ? 'pt-16' : '' }}">
    <div class="mx-auto grid max-w-7xl gap-5 lg:grid-cols-5">
        <article class="relative min-h-[380px] overflow-hidden rounded-2xl text-white lg:col-span-3">
            <img src="{{ $edition('2024') }}" alt="{{ $V['alt_venue'] }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy" decoding="async">
            <div class="absolute inset-0 bg-gradient-to-t from-[#041C12] via-[#041C12]/50 to-transparent" aria-hidden="true"></div>
            <div class="absolute inset-x-0 bottom-0 p-8">
                <h2 class="font-serif text-3xl font-semibold leading-tight sm:text-4xl">{{ $event?->lokasi ?: __('asic-landing.hero_info.venue_default') }}</h2>
                <p class="mt-2 text-white/85">{{ $heroDates }}</p>
                @foreach($venueBlocks as $block)<p class="mt-2 max-w-xl text-sm text-white/80">{{ $block->localized('isi') }}</p>@endforeach
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode(config('asic.venue_map_query') ?: ($event?->lokasi ?: __('asic-landing.hero_info.venue_default'))) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#06291A] hover:bg-[#E2ECE5]"><span class="material-symbols-outlined text-[18px]">map</span>{{ $L['open_map'] }}</a>
                    @foreach(['venue', 'accommodation', 'travel'] as $page)
                        @if($pages[$page] ?? false)<a href="{{ route('public.'.$page) }}" class="inline-flex items-center rounded-full px-5 py-2.5 text-sm font-bold ring-1 ring-white/50 hover:bg-white/10">{{ __('asic-public.nav.'.$page) }}</a>@endif
                    @endforeach
                </div>
            </div>
        </article>
        <article class="relative min-h-[380px] overflow-hidden rounded-2xl text-white lg:col-span-2">
            <img src="{{ $photo('jam-gadang') }}" alt="{{ $V['alt_jamgadang'] }}" class="absolute inset-0 h-full w-full object-cover object-[center_85%]" loading="lazy" decoding="async">
            <div class="absolute inset-0 bg-gradient-to-t from-[#041C12] via-[#041C12]/30 to-transparent" aria-hidden="true"></div>
            <div class="absolute inset-x-0 bottom-0 p-8">
                <h2 class="font-serif text-3xl font-semibold leading-tight">{{ $V['fieldtrip_title'] }}</h2>
                <p class="mt-2 text-sm text-white/85">{{ $V['fieldtrip_desc'] }}</p>
            </div>
        </article>
    </div>
</section>

{{-- PANITIA --}}
@if($committeeBlocks->isNotEmpty())
<section id="committee" class="scroll-mt-24 bg-white px-6 py-16 lg:px-16">
    <div class="mx-auto max-w-7xl">
        <h2 class="font-serif text-3xl font-semibold text-[#182820] sm:text-[40px]">{{ $L['committee_title'] }}</h2>
        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($committeeBlocks as $block)
                <article class="rounded-2xl bg-[#F7FAF8] p-5 ring-1 ring-[#e3ebe5]">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#0F6238]">{{ $block->localized('judul') }}</p>
                    <p class="mt-2 font-semibold text-[#182820]">{!! nl2br(e($block->localized('isi'))) !!}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- SPONSORSHIP --}}
<section id="sponsorship" class="relative scroll-mt-24 overflow-hidden px-6 py-16 text-white lg:px-16">
    <img src="{{ $photo('audience') }}" alt="" class="absolute inset-0 h-full w-full object-cover" loading="lazy" decoding="async">
    <div class="absolute inset-0 bg-gradient-to-r from-[#041C12] via-[#041C12]/90 to-[#041C12]/60" aria-hidden="true"></div>
    <div class="relative mx-auto grid max-w-7xl gap-10 lg:grid-cols-2 lg:items-center">
        <div>
            <h2 class="font-serif text-3xl font-semibold leading-tight sm:text-[40px]">{{ $V['sponsor_title'] }}</h2>
            <p class="mt-4 max-w-lg text-[16px] text-white/85">{{ $L['sponsor_lead'] }}</p>
            <a href="{{ route('public.sponsorship') }}" class="mt-8 inline-flex items-center gap-2 rounded-full bg-[#E9B41A] px-6 py-3.5 text-[15px] font-bold text-[#06291A] hover:bg-[#F4C63C]">{{ $L['sponsor_cta'] }} <span class="material-symbols-outlined text-[18px]">arrow_outward</span></a>
        </div>
        @if($packages->isNotEmpty())
            <div class="grid gap-3">
                @foreach($packages as $package)
                    {{-- Label harga selalu di bawah judul & manfaat, agar teks harga yang panjang tidak keluar kartu di HP. --}}
                    <article class="flex min-w-0 flex-col items-start gap-3 rounded-2xl bg-white/10 p-5 ring-1 ring-white/15 backdrop-blur">
                        <div class="min-w-0">
                            <h3 class="font-serif text-xl font-semibold">{{ $package->nama }}</h3>
                            @if($package->localized('manfaat'))<p class="mt-1 whitespace-pre-line break-words text-sm text-white/80">{{ $package->localized('manfaat') }}</p>@endif
                        </div>
                        @if($package->harga_teks)<span class="max-w-full break-words rounded-2xl bg-white/15 px-3 py-1.5 text-xs font-semibold leading-snug">{{ $package->harga_teks }}</span>@endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- PENYELENGGARA & MITRA (logo dari Konten > Sponsor & mitra) --}}
@if(($sponsors ?? collect())->isNotEmpty())
<section id="partners" class="scroll-mt-24 bg-white px-6 py-16 lg:px-16">
    <div class="mx-auto max-w-6xl">
        <h2 class="text-center font-serif text-3xl font-semibold text-[#182820] sm:text-4xl">{{ __('asic-public.partners_title') }}</h2>
        <div class="mt-10">@include('public.partials.sponsor-logos', ['sponsors' => $sponsors])</div>
    </div>
</section>
@endif

{{-- AJAKAN BERGABUNG --}}
<section class="px-6 py-16 lg:px-16">
    <div class="mx-auto grid max-w-7xl overflow-hidden rounded-2xl bg-white ring-1 ring-[#dce4da] lg:grid-cols-2">
        <div class="p-8 sm:p-12">
            <h2 class="font-serif text-3xl font-semibold leading-tight text-[#182820]">{{ __('asic-landing.steps_title') }}</h2>
            <ol class="mt-8 space-y-5">
                @foreach([1, 2, 3, 4] as $n)
                    <li class="flex gap-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-[#0A4527] font-serif text-lg font-semibold text-[#E9B41A]">{{ $n }}</span>
                        <div><h3 class="font-bold text-[#182820]">{{ __('asic-landing.step_'.$n.'_title') }}</h3><p class="text-[15px] text-[#4F5D55]">{{ __('asic-landing.step_'.$n.'_desc') }}</p></div>
                    </li>
                @endforeach
            </ol>
            <div class="mt-10 flex flex-wrap gap-3">
                <a href="{{ route('auth.participant.register') }}" data-expand class="inline-flex items-center gap-2 rounded-full bg-[#0A4527] px-6 py-3.5 text-[15px] font-bold text-white hover:bg-[#0F6238]">{{ __('asic-landing.btn_register') }} <span class="material-symbols-outlined text-[18px]">arrow_outward</span></a>
                <a href="{{ route('login') }}" data-expand class="inline-flex items-center rounded-full px-6 py-3.5 text-[15px] font-bold text-[#0A4527] ring-1 ring-[#0A4527] hover:bg-[#E2ECE5]">{{ __('asic-landing.btn_login') }}</a>
            </div>
        </div>
        <div class="relative min-h-[320px]">
            <img src="{{ $photo('farmer-portrait') }}" alt="{{ $V['alt_farmer'] }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy" decoding="async">
        </div>
    </div>
</section>

@include('public._landing_content')
@endsection
