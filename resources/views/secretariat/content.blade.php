@extends('layouts.portal', ['role' => 'secretariat', 'roleName' => __('asic-secretariat.content_page.title'), 'nav' => $secNav, 'title' => __('asic-secretariat.content_page.title')])

@section('content')
<main class="space-y-10">
    @include('content._events')
    @include('content._submission_links')
    @include('content.manager')
</main>
@endsection
