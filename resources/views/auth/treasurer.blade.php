@extends('layouts.auth', ['title' => __('asic-auth.treasurer_portal') . ' - ASIC 2027', 'photo' => 'images/asic/photos/conference-hall.jpg'])

@section('content')
@include('auth._login_form', [
    'badge' => __('asic-auth.treasurer_portal'), 'icon' => 'account_balance',
    'desc' => __('asic-auth.treasurer_desc'), 'emailLabel' => __('asic-auth.treasurer_email_label'), 'emailPlaceholder' => __('asic-auth.treasurer_email_placeholder'),
])
@endsection
