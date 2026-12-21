{{-- Satu blok konten panitia (EventContent): judul, isi, tautan resmi. --}}
<section class="border-t border-[#cfdad2] py-8 first:border-t-0 first:pt-0">
    @if($block->localized('judul'))<h2 class="text-2xl font-bold leading-tight text-[#0A4527]">{{ $block->localized('judul') }}</h2>@endif
    <div class="info-prose mt-3 max-w-[70ch]">{{ \App\Support\RichText::html($block->localized('isi')) }}</div>
    @if($block->tautan && preg_match('#^(https://|mailto:)#i', $block->tautan))
        <a href="{{ $block->tautan }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-[16px] font-bold text-[#0A4527] ring-1 ring-[#0A4527] hover:bg-[#E2ECE5]">{{ $linkLabel ?? __('asic-info.link') }}<span class="material-symbols-outlined text-[19px]" aria-hidden="true">open_in_new</span></a>
    @endif
</section>
