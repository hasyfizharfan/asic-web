{{-- Perbedaan oral dan poster. Gambar dibuat dengan SVG agar ukuran poster dan pembagian waktunya terlihat sesuai skala. --}}
@php $P = trans('asic-landing.present'); $oral = $guides['presentation_oral'] ?? null; $poster = $guides['presentation_poster'] ?? null; @endphp
<h3 class="mt-16 font-serif text-3xl font-semibold text-[#182820] sm:text-4xl">{{ $P['title'] }}</h3>
<div class="mt-6 grid gap-5 lg:grid-cols-2">
    <article class="flex flex-col overflow-hidden rounded-2xl bg-white ring-1 ring-[#dce4da]">
        <div class="bg-[#E6F4EA] px-6 pt-6">
            <svg viewBox="0 0 440 210" class="mx-auto block h-56 w-full max-w-[460px]" role="img" aria-label="{{ $P['oral_alt'] }}">
                <rect x="120" y="14" width="250" height="140" rx="4" fill="#fff" stroke="#0B5D2E" stroke-width="5"/>
                <rect x="142" y="34" width="118" height="11" fill="#0B5D2E"/><rect x="142" y="54" width="84" height="7" fill="#a9cdb5"/><rect x="142" y="68" width="98" height="7" fill="#a9cdb5"/><rect x="142" y="82" width="72" height="7" fill="#a9cdb5"/>
                <path d="M272 134V98M296 134V78M320 134V88M344 134V56" stroke="#F5C518" stroke-width="14"/><path d="M258 135h98" stroke="#0B5D2E" stroke-width="3"/>
                <circle cx="62" cy="70" r="17" fill="#182820"/><path d="M36 210v-76c0-22 12-36 26-36s26 14 26 36v76z" fill="#182820"/><path d="M80 118l38-22" stroke="#182820" stroke-width="11" stroke-linecap="round"/>
                <path d="M20 152h62l-7 58H27z" fill="#168348"/>
                <g fill="#0f3d24"><circle cx="150" cy="192" r="13"/><circle cx="200" cy="196" r="13"/><circle cx="250" cy="192" r="13"/><circle cx="300" cy="196" r="13"/><circle cx="350" cy="192" r="13"/><circle cx="400" cy="196" r="13"/></g>
            </svg>
        </div>
        <div class="flex flex-1 flex-col p-6">
            <h4 class="text-2xl font-bold text-[#182820]">{{ $oral?->localized('judul') ?: $P['oral'] }}</h4>
            <p class="mt-1 text-[17px] leading-snug text-[#3b4a40]">{{ $P['oral_lead'] }}</p>
            <div class="mt-5">
                <div class="flex h-12 overflow-hidden rounded-lg text-[16px] font-bold"><span class="flex w-[70%] items-center justify-center bg-[#0B5D2E] text-white">{{ $P['talk'] }}</span><span class="flex w-[30%] items-center justify-center bg-[#F5C518] px-1 text-center leading-tight text-[#0f3d24]">{{ $P['discuss'] }}</span></div>
                <div class="mt-1 flex text-sm font-bold text-[#4F5D55]"><span class="w-[70%]">0</span><span class="flex-1">7</span><span>{{ $P['minutes'] }}</span></div>
            </div>
            @if($oral?->localized('isi'))<p class="mt-auto border-t border-[#e3ebe5] pt-4 text-[16px] leading-snug text-[#3b4a40]">{!! nl2br(e($oral->localized('isi'))) !!}</p>@endif
        </div>
    </article>
    <article class="flex flex-col overflow-hidden rounded-2xl bg-white ring-1 ring-[#dce4da] sm:flex-row">
        <div class="bg-[#FEF6D8] px-4 pt-6 sm:w-[46%] sm:shrink-0">
            <svg viewBox="0 0 250 420" class="mx-auto block h-[380px] w-full sm:h-full sm:max-h-[460px]" role="img" aria-label="{{ $P['poster_alt'] }}">
                <path d="M120 24v-8M240 24v-8M120 16h120" stroke="#7a5d00" stroke-width="2" fill="none"/><text x="180" y="11" text-anchor="middle" font-size="15" font-weight="700" fill="#7a5d00">60 cm</text>
                <path d="M100 28h8M100 348h8M104 28v320" stroke="#7a5d00" stroke-width="2" fill="none"/><text transform="translate(96 188) rotate(-90)" text-anchor="middle" font-size="15" font-weight="700" fill="#7a5d00">160 cm</text>
                <rect x="120" y="28" width="120" height="320" fill="#fff" stroke="#0B5D2E" stroke-width="4"/>
                <g font-size="13" font-weight="700" text-anchor="middle">
                    <rect x="128" y="36" width="104" height="42" fill="#0B5D2E"/><text x="180" y="62" fill="#fff">{{ $P['parts'][0] }}</text>
                    @foreach([84 => 26, 114 => 46, 164 => 40, 208 => 36, 248 => 54, 306 => 34] as $y => $h)
                        <rect x="128" y="{{ $y }}" width="104" height="{{ $h }}" fill="{{ $loop->iteration === 5 ? '#F5C518' : '#E6F4EA' }}"/><text x="180" y="{{ $y + $h / 2 + 5 }}" fill="#0f3d24">{{ $P['parts'][$loop->iteration] }}</text>
                    @endforeach
                </g>
                <path d="M180 348v30M180 378l-42 30M180 378l42 30" stroke="#0B5D2E" stroke-width="5" stroke-linecap="round"/>
                <circle cx="46" cy="112" r="20" fill="#182820"/><path d="M18 270v-88c0-26 12-42 28-42s28 16 28 42v88z" fill="#182820"/><path d="M28 268h36v142H50V300h-8v110H28z" fill="#182820"/>
            </svg>
        </div>
        <div class="flex flex-1 flex-col p-6">
            <h4 class="text-2xl font-bold text-[#182820]">{{ $poster?->localized('judul') ?: $P['poster'] }}</h4>
            <p class="mt-1 text-[17px] leading-snug text-[#3b4a40]">{{ $P['poster_lead'] }}</p>
            @if($poster?->localized('isi'))<p class="mt-5 border-t border-[#e3ebe5] pt-4 text-[16px] leading-snug text-[#3b4a40]">{!! nl2br(e($poster->localized('isi'))) !!}</p>@endif
        </div>
    </article>
</div>
