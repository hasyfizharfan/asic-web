@extends('layouts.info', ['active' => 'travel'])

@section('info')
@forelse($blocks->sortBy(fn ($b) => array_search($b->section, ['visa', 'pickup', 'travel'], true)) as $block)
    @include('public.info._block', ['block' => $block])
@empty
    @include('public.info._empty')
@endforelse
@endsection
