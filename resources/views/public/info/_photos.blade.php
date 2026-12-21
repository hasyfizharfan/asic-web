{{-- Galeri dengan jendela perbesar (keyboard: panah dan Esc). $groups: [judul => koleksi ['url', 'caption']]. --}}
@php $P = trans('asic-info.gallery'); $all = $groups->flatten(1)->values(); $n = 0; @endphp
<div x-data="{
    photos: @js($all), i: 0,
    show(i) { this.i = i; this.$refs.box.showModal(); },
    step(d) { this.i = (this.i + d + this.photos.length) % this.photos.length; }
}">
    @foreach($groups as $name => $photos)
        <section class="{{ $titles && ! $loop->first ? 'mt-14' : '' }}">
            @if($titles)
                <div class="mb-4 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1"><h2 class="text-3xl font-bold leading-tight text-[#0A4527]">{{ $name }}</h2>@if($link = ($links[$name] ?? null))<a href="{{ $link }}" class="text-[16px] font-bold text-[#0A4527] underline underline-offset-4 hover:no-underline">{{ $P['edition'] }}</a>@endif</div>
            @endif
            {{-- Foto pertama besar; sisa baris terakhir dilebarkan agar tidak ada celah. --}}
            @php $count = $photos->count(); $rest = $count > 3 ? ($count - 3) % 3 : 0; @endphp
            <ul class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-6">
                @foreach($photos as $photo)
                    <li class="{{ $count < 3 ? ($count === 1 ? 'col-span-2 md:col-span-6' : 'col-span-2 md:col-span-3') : ($loop->first ? 'col-span-2 md:col-span-4 md:row-span-2' : ($loop->remaining < $rest ? ($rest === 1 ? 'md:col-span-6' : 'md:col-span-3') : 'md:col-span-2')) }} {{ $loop->last && $count % 2 === 0 ? 'max-md:col-span-2' : '' }}">
                        <button type="button" @click="show({{ $n++ }})" aria-label="{{ $P['open'] }}: {{ $photo['caption'] }}" class="group relative block h-full w-full overflow-hidden rounded-[12px] bg-[#0F6238]">
                            <img src="{{ $photo['url'] }}" alt="{{ $photo['caption'] }}" loading="lazy" decoding="async" class="{{ $count > 3 && $loop->remaining < $rest ? 'aspect-[3/2] md:aspect-[2/1]' : 'aspect-[3/2]' }} h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]">
                            @if($photo['caption'])<span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#04170d]/90 to-transparent px-4 pb-3 pt-10 text-left text-[15px] font-bold leading-snug text-white">{{ $photo['caption'] }}</span>@endif
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
    <dialog x-ref="box" class="info-lightbox" @click.self="$el.close()" @keydown.left.prevent="step(-1)" @keydown.right.prevent="step(1)">
        <div class="grid h-full grid-rows-[auto_minmax(0,1fr)_auto] gap-3 p-4 sm:p-6" @click.self="$refs.box.close()">
            <button type="button" @click="$refs.box.close()" aria-label="{{ $P['close'] }}" class="justify-self-end rounded-full bg-white/10 p-2.5 hover:bg-white/20"><span class="material-symbols-outlined">close</span></button>
            <img :src="photos[i]?.url" :alt="photos[i]?.caption" class="m-auto max-h-full max-w-full object-contain">
            <div class="flex items-center justify-center gap-5">
                <button type="button" @click="step(-1)" aria-label="{{ $P['prev'] }}" class="rounded-full bg-white/10 p-2.5 hover:bg-white/20"><span class="material-symbols-outlined">chevron_left</span></button>
                <p class="min-w-0 text-center text-[16px]" aria-live="polite"><span class="font-bold" x-text="photos[i]?.caption"></span> <span class="tabular-nums text-white/75" x-text="(i + 1) + '/' + photos.length"></span></p>
                <button type="button" @click="step(1)" aria-label="{{ $P['next'] }}" class="rounded-full bg-white/10 p-2.5 hover:bg-white/20"><span class="material-symbols-outlined">chevron_right</span></button>
            </div>
        </div>
    </dialog>
</div>
