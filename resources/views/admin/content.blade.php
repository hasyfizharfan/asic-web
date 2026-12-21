@extends('layouts.portal', ['role' => 'admin', 'roleName' => __('asic-nav.public_content'), 'nav' => $adminNav ?? null, 'title' => __('asic-nav.public_content')])

@section('content')
<main class="space-y-10">
    @include('content._events')
    @include('content._submission_links')
    @include('content.manager')
</main>
@endsection
