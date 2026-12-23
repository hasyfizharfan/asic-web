{{-- Ajakan mengirim slide: presenter oral yang sudah membayar tetapi slidenya belum masuk (App\Support\Slides). $slidesMissing = daftar registrasi. --}}
@foreach($slidesMissing as $paper)
    @php $slideDue = \App\Support\Slides::due($paper->event); @endphp
    <section class="flex flex-col gap-4 rounded-2xl border border-[#E9B41A] bg-[#FEF6D8] p-5 text-[#4d3b00] sm:flex-row sm:items-center sm:justify-between">
        <div class="flex min-w-0 items-center gap-4">
            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-[#E9B41A] text-[#06291A]"><span class="material-symbols-outlined" aria-hidden="true">co_present</span></span>
            <div class="min-w-0"><h2 class="text-xl font-bold leading-tight">{{ __('asic-participant.portal.slides.title') }}</h2>
                <p class="mt-0.5 line-clamp-2 text-[16px]">{{ $paper->abstractSubmission?->judul_abstrak }}</p>
                @if($slideDue)<p class="text-[16px] font-bold">{{ __('asic-participant.portal.slides.due', ['date' => \App\Support\DateRange::short($slideDue)]) }}</p>@endif</div>
        </div>
        <a href="{{ route('portal.participant.full-paper', ['id_registration' => $paper->id_registration]) }}" class="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-[#06291A] px-6 text-[16px] font-bold text-white hover:bg-primary">{{ __('asic-participant.portal.slides.cta') }}<span class="material-symbols-outlined asic-arrow text-[20px]" aria-hidden="true">arrow_forward</span></a>
    </section>
@endforeach
