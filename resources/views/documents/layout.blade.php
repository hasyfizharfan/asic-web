<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @php
        // Kerapatan 0 (normal) sampai 6 (paling rapat). DocumentRenderer menaikkannya sampai isi muat satu halaman.
        $d = max(0, min(6, (int) ($density ?? 0)));
        $font = [11.5, 11, 10.5, 10, 9.5, 9, 8.5][$d];
        $line = [1.35, 1.28, 1.22, 1.17, 1.12, 1.08, 1.05][$d];
        $gap = [8, 7, 6, 5, 4, 3, 2][$d];
        $margin = [[1.6, 1.8], [1.4, 1.6], [1.3, 1.5], [1.2, 1.4], [1.1, 1.3], [1.0, 1.2], [0.9, 1.1]][$d];
        $note = [10, 9.75, 9.5, 9.25, 9, 8.5, 8][$d];
        $sign = \App\Support\SignatureLayout::render($signature_layout, ! empty($studio) ? [] : $signer);
    @endphp
    @page { margin: {{ $margin[0] }}cm 2cm {{ $margin[1] }}cm 2cm; }
    body { font-family: "Times New Roman", Times, serif; font-size: {{ $font }}pt; line-height: {{ $line }}; color: #000; }
    .kop { width: 100%; border-bottom: 3px double #1f5c3a; padding-bottom: {{ max(3, 6 - $d) }}px; margin-bottom: {{ $gap + 6 - $d }}px; }
    .kop td { vertical-align: middle; }
    .kop .logo { width: 70px; text-align: center; }
    .kop .logo img { max-width: 64px; max-height: 64px; }
    .kop .text { text-align: center; }
    .kop .t1 { font-size: 12pt; font-weight: bold; color: #1f5c3a; white-space: nowrap; }
    .kop .t2 { font-size: 11pt; font-weight: bold; }
    .kop .t3 { font-size: 8.5pt; }
    h1 { font-size: {{ 15 - $d * 0.4 }}pt; text-align: center; margin: 4px 0 2px; }
    .ref { text-align: center; margin-bottom: {{ $gap + 6 - $d }}px; }
    p { margin: 0 0 {{ $gap }}px; text-align: justify; }
    .title { text-align: center; font-weight: bold; font-style: italic; margin: {{ $gap - 2 }}px 0 {{ $gap }}px; }
    table.info td { padding: {{ $d > 3 ? 0 : 1 }}px 4px; vertical-align: top; }
    table.grid { width: 100%; border-collapse: collapse; margin: {{ $gap - 2 }}px 0; }
    table.grid th, table.grid td { border: 1px solid #555; padding: {{ max(1.5, 4 - $d * 0.5) }}px 6px; vertical-align: top; }
    table.grid th { background: #e8f3ec; }
    .right { text-align: right; }
    .sign { width: {{ \App\Support\SignatureLayout::BLOCK_WIDTH }}mm; margin-left: {{ $sign['left'] }}mm; margin-top: {{ $gap * 2 }}px; page-break-inside: avoid; }
    .sign .box { position: relative; height: {{ $sign['gap'] }}mm; }
    .sign .box img { position: absolute; }
    .sign .marker { position: absolute; left: 0; top: 0; font-size: 1pt; line-height: 1; color: #ffffff; }
    .sign .name { font-weight: bold; text-decoration: underline; }
    .note { font-size: {{ $note }}pt; }
    .sample-note { position: fixed; bottom: -0.9cm; left: 0; right: 0; text-align: center; font-size: 7.5pt; color: #8a8a8a; font-family: 'DejaVu Sans', sans-serif; }
</style>
</head>
<body>
@if(! empty($sample))<div class="sample-note">Document format preview · the participant data shown here is not real</div>@endif
<table class="kop">
    <tr>
        <td class="logo">@if($logoLeft)<img src="{{ $logoLeft }}">@endif</td>
        <td class="text">
            <div class="t1">{{ $letterhead['title'] }}</div>
            <div class="t2">{{ $letterhead['subtitle'] }}</div>
            <div class="t3">Address: {{ $letterhead['address'] }}</div>
            @if(!empty($letterhead['contact']))<div class="t3">{{ $letterhead['contact'] }}</div>@endif
        </td>
        <td class="logo">@if($logoRight)<img src="{{ $logoRight }}">@endif</td>
    </tr>
</table>

@yield('content')

@hasSection('no-sign')
@else
<div class="sign">
    <div>{{ $city }}, {{ \Carbon\Carbon::parse($tanggal)->format('d F Y') }}</div>
    @if(($signer['title'] ?? '') === 'Chair Person')<div>Chair Person,</div>@endif
    <div class="box">
        @if(! empty($studio))<div class="marker">[[sign]]</div>@endif
        @foreach($sign['images'] as $image)<img src="{{ $image['src'] }}" style="{{ $image['style'] }}" alt="">@endforeach
    </div>
    <div class="name">{{ $signer['name'] }}</div>
    @if(($signer['title'] ?? '') !== 'Chair Person')<div>{{ $signer['title'] }}</div>@endif
</div>
@endif
</body>
</html>
