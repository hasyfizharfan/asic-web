@extends('layouts.info', ['active' => 'gallery'])

@section('info')
@if($groups->isEmpty())
    @include('public.info._empty')
@else
    @include('public.info._photos', [
        'titles' => true, 'links' => $archiveLinks,
        'groups' => $groups->map(fn ($photos) => $photos->map(fn ($p) => ['url' => \Illuminate\Support\Facades\Storage::disk('public')->url($p->file_path), 'caption' => $p->localized('caption')])),
    ])
@endif
@endsection
