{{-- Tema konferensi: foto membesar sampai memenuhi layar saat halaman digulir (resources/js/motion.js, scrollExpand). --}}
<section class="asic-expand bg-[#041C12] text-white" aria-label="{{ $V['theme_label'] }}" data-scroll-expand>
    <div class="asic-expand__stage">
        <div class="asic-expand__frame">
            <img src="{{ $photo('theme-drone') }}" alt="" class="asic-expand__media" loading="lazy" decoding="async">
            <div class="asic-expand__scrim" aria-hidden="true"></div>
            <div class="asic-expand__overlay">
                <p class="text-[16px] font-bold text-[#E9B41A]">{{ $V['theme_label'] }}</p>
                <blockquote lang="en" class="mt-4 max-w-5xl font-serif text-3xl font-semibold leading-[1.15] sm:text-5xl lg:text-6xl">{{ $event?->tema ?: $V['theme_default'] }}</blockquote>
            </div>
        </div>
        <p class="asic-expand__title" aria-hidden="true">ASIC 2027</p>
    </div>
</section>
