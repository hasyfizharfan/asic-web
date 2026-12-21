{{-- Baris satu berkas unduhan (DocumentTemplate). --}}
@php
    $D = trans('asic-info.downloads');
    $ext = strtolower(pathinfo((string) $file->file_template, PATHINFO_EXTENSION));
    $kind = ['doc' => 'Word', 'docx' => 'Word', 'ppt' => 'PowerPoint', 'pptx' => 'PowerPoint', 'pdf' => 'PDF'][$ext] ?? strtoupper($ext);
    $size = $file->ukuran_file ? ($file->ukuran_file >= 1048576 ? number_format($file->ukuran_file / 1048576, 1).' MB' : max(1, (int) round($file->ukuran_file / 1024)).' KB') : null;
    $meta = collect([$kind, $size, $file->subjenis ? __('asic-documents.subtypes.'.$file->subjenis) : null, $file->bahasa ? strtoupper($file->bahasa) : null, $file->versi ? 'v'.$file->versi : null])->filter()->implode(', ');
@endphp
<div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
    <p class="min-w-0"><span class="block text-[17px] font-bold leading-snug text-[#182820]">{{ $file->nama_template }}</span><span class="text-[15px] text-[#4A584F]">{{ $meta }}</span></p>
    <p class="flex gap-2">
        <button type="button" x-data @click="window.asicPreview(@js(route('public.downloads.file', $file->id_template)), @js($file->nama_template), @js($ext))" class="rounded-full px-5 py-2.5 text-[16px] font-bold text-[#0A4527] ring-1 ring-[#0A4527] hover:bg-[#E2ECE5]">{{ $D['preview'] }}</button>
        <a href="{{ route('public.downloads.file', $file->id_template) }}" class="inline-flex items-center gap-2 rounded-full bg-[#0A4527] px-5 py-2.5 text-[16px] font-bold text-white hover:bg-[#0F6238]"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">download</span>{{ $D['download'] }}</a>
    </p>
</div>
