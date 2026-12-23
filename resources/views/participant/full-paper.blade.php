@php
    $t = trans('asic-participant.portal.full_paper');
    $reg = $registration;
    $ready = $reg && $reg->isPresenter() && $reg->abstractSubmission?->status_abstrak === 'Diterima';
    $files = $reg?->participantFiles->where('jenis_file', 'Presentasi')->sortByDesc('id_file')->values() ?? collect();
    $publication = $reg?->isPresenter() && in_array($reg->publication_option, \App\Support\SubmissionLinks::OPTIONS, true) ? $reg->publication_option : null;
    $link = $publication ? \App\Support\SubmissionLinks::all()[$publication] : null;
    $window = $publication ? \App\Support\SubmissionLinks::window($reg->event) : null;
@endphp
@extends('layouts.portal', ['role' => 'participant', 'roleName' => $t['title'], 'title' => $t['title']])

@section('content')
<main class="mx-auto max-w-3xl space-y-6">
    <h1 class="font-bold">{{ $t['title'] }}</h1>
    @include('participant._papers', ['route' => 'portal.participant.full-paper', 'papers' => $papers->filter(fn ($r) => $r->abstractSubmission?->status_abstrak === 'Diterima')->values()])
    @if(! $ready)
        <p role="status" class="flex gap-3 rounded-2xl border border-[#f5e3a3] bg-[#FEF6D8] p-5 text-[17px] text-[#5c4700]"><span class="material-symbols-outlined text-[24px]" aria-hidden="true">info</span>{{ $reg && ! $reg->isPresenter() ? $t['listener_note'] : $t['not_accepted_note'] }}</p>
    @elseif(! \App\Support\Slides::applies($reg) && $files->isEmpty())
        <section class="flex items-start gap-4 rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6">
            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-[#E2ECE5] text-primary"><span class="material-symbols-outlined" aria-hidden="true">image</span></span>
            <div class="min-w-0"><h2 class="text-xl font-bold">{{ $reg->abstractSubmission->judul_abstrak }}</h2><p class="mt-1 text-[17px]">{{ $t['poster_note'] }} <a href="{{ route('public.guidelines') }}" class="font-bold text-primary underline">{{ $t['guide'] }}</a></p></div>
        </section>
    @else
        <section class="rounded-2xl border border-surface-container-highest bg-surface-container-lowest p-6" x-data="{
            name: '', busy: false, error: '',
            async upload(event) {
                this.error = ''; this.busy = true;
                const r = await window.asicApi.upload('/api/registrations/{{ $reg->id_registration }}/files', new FormData(event.target));
                this.busy = false;
                if (!r.ok) { this.error = r.errors?.file?.[0] || r.error || @js($t['upload_failed']); return; }
                window.location.reload();
            }
        }">
            <h2 class="text-xl font-bold">{{ $reg->abstractSubmission->judul_abstrak }}</h2>
            @if($files->isEmpty() && \App\Support\Slides::applies($reg) && ($due = \App\Support\Slides::due($reg->event)))<p class="mt-1 text-[17px] font-bold text-[#7a5d00]">{{ __('asic-participant.portal.slides.due', ['date' => \App\Support\DateRange::short($due)]) }}</p>@endif
            @if($files->isNotEmpty())
                @php $file = $files->first(); @endphp
                <div class="mt-5 flex flex-wrap items-center justify-between gap-4 rounded-xl bg-[#E9F6EE] p-4">
                    <p class="flex min-w-0 items-center gap-3"><span class="material-symbols-outlined text-[28px] text-[#15803D]" aria-hidden="true">check_circle</span><span class="min-w-0"><b class="block break-words">{{ $file->nama_file }}</b><span class="text-[15px] text-on-surface-variant">{{ str_replace(':date', \Illuminate\Support\Carbon::parse($file->tanggal_upload)->timezone('Asia/Jakarta')->translatedFormat('j M Y, H.i'), $t['sent_at']) }}</span></span></p>
                    <a href="{{ route('api.participant-files.download', $file->id_file) }}" class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-primary px-4 font-bold text-primary hover:bg-white"><span class="material-symbols-outlined text-[19px]" aria-hidden="true">download</span>{{ $t['download'] }}</a>
                </div>
            @endif
            <form data-tour="ppt" @submit.prevent="upload($event)" class="mt-5">
                <input type="hidden" name="jenis_file" value="Presentasi">
                <label class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed border-[#9aaa9e] px-5 py-8 text-center hover:border-primary focus-within:border-primary">
                    <span class="material-symbols-outlined text-[34px] text-primary" aria-hidden="true">co_present</span>
                    <span class="break-all font-bold" x-text="name || @js($files->isEmpty() ? $t['choose'] : $t['replace'])"></span>
                    <span class="text-[15px] text-on-surface-variant">{{ $t['format'] }}</span>
                    <input type="file" name="file" required accept=".ppt,.pptx" class="sr-only" @change="name = $event.target.files[0]?.name || ''; error = ''">
                </label>
                <p x-show="error" x-text="error" style="display: none" role="alert" class="mt-3 font-bold text-error"></p>
                <button type="submit" x-show="name" style="display: none" :disabled="busy" class="mt-4 h-12 w-full rounded-xl bg-primary font-bold text-white disabled:opacity-60 sm:w-auto sm:px-8" x-text="busy ? @js($t['uploading']) : @js($t['upload'])"></button>
            </form>
            <p class="mt-4 text-[15px] text-on-surface-variant">{{ $t['name_hint'] }} <a href="{{ route('public.guidelines') }}" class="font-bold text-primary underline">{{ $t['guide'] }}</a></p>
        </section>
    @endif
    @if($publication)
        <section data-tour="paper-link" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E9B41A] bg-[#FEF6D8] p-6 text-[#4d3b00]">
            <div class="max-w-xl"><h2 class="text-xl font-bold">{{ str_replace(':publication', __('asic-participant.portal.reg.publications.'.$publication), $t['paper_title']) }}</h2><p class="mt-1 text-[16px]">{{ $window ? str_replace(':date', $window, $t['paper_when']) : '' }} {{ $link ? $t['paper_open'] : $t['paper_soon'] }}</p></div>
            @if($link)<a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-12 items-center gap-2 rounded-xl bg-[#06291A] px-6 font-bold text-white hover:bg-primary">{{ $t['paper_button'] }}<span class="material-symbols-outlined text-[20px]" aria-hidden="true">open_in_new</span></a>@endif
        </section>
    @endif
</main>
@endsection
