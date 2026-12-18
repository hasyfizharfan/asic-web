{{-- Pilihan negara dari daftar baku (App\Support\Countries). Nilai lama di luar daftar ditampilkan agar tidak hilang diam-diam. --}}
@props(['name' => 'country', 'value' => null, 'required' => false])
@php
    $countries = \App\Support\Countries::all();
    $current = $value ?? old($name);
    $legacy = filled($current) && ! in_array($current, $countries, true);
@endphp
<select name="{{ $name }}" @if($required) required @endif autocomplete="country-name" {{ $attributes->merge(['class' => 'mt-1 w-full']) }}>
    <option value="" @selected(blank($current))>{{ __('asic-common.country_placeholder') }}</option>
    @if($legacy)
        <option value="{{ $current }}" selected>{{ $current }}</option>
    @endif
    @foreach($countries as $code => $country)
        <option value="{{ $country }}" data-code="{{ $code }}" @selected($current === $country)>{{ $country }}</option>
    @endforeach
</select>
