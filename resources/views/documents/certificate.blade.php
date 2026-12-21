{{-- KF-27: sertifikat A4 mendatar. Susunannya diatur panitia di Admin > Desain sertifikat (App\Support\CertificateLayout).
     Posisi memakai milimeter, sama dengan papan desain. Isi berasal dari data registrasi/event. --}}
@php
    use App\Support\CertificateLayout as Cert;
    $layout = $layout ?? Cert::current();
    $values = Cert::values(get_defined_vars());
    $uri = function (string $source) use ($signer): ?array {
        $data = Cert::image($source, $signer ?? []);
        if ($data === null) return null;
        $size = @getimagesizefromstring($data);
        return ['src' => 'data:'.($size['mime'] ?? 'image/svg+xml').';base64,'.base64_encode($data), 'ratio' => $size && $size[1] ? $size[0] / $size[1] : null];
    };
    $frame = $layout['frame'];
    $fontDir = public_path('fonts/carlito');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    @foreach(['Regular' => ['normal', 'normal'], 'Bold' => ['bold', 'normal'], 'Italic' => ['normal', 'italic'], 'BoldItalic' => ['bold', 'italic']] as $file => [$weight, $style])
    @font-face { font-family: 'Carlito'; font-weight: {{ $weight }}; font-style: {{ $style }}; src: url('{{ $fontDir }}/Carlito-{{ $file }}.ttf') format('truetype'); }
    @endforeach
    @page { margin: 0; }
    body { margin: 0; }
    .t, .i, .f, .bg { position: absolute; }
    .t { line-height: 1.2; }
</style>
</head>
<body>
@if($layout['paper'] !== '#FFFFFF')<div class="bg" style="left: 0; top: 0; width: 297mm; height: 210mm; background: {{ $layout['paper'] }};"></div>@endif
@if($layout['background'] && ($bg = $uri($layout['background'])))<img class="bg" src="{{ $bg['src'] }}" style="left: 0; top: 0; width: 297mm; height: 210mm;" alt="">@endif
@if($frame['style'] !== 'none')
    @foreach($frame['style'] === 'double' ? [[0, 0.9], [2, 0.35]] : [[0, 0.7]] as [$gap, $thick])
        @php $in = $frame['inset'] + $gap; @endphp
        <div class="f" style="left: {{ $in }}mm; top: {{ $in }}mm; width: {{ 297 - 2 * $in - 2 * $thick }}mm; height: {{ 210 - 2 * $in - 2 * $thick }}mm; border: {{ $thick }}mm solid {{ $frame['color'] }};"></div>
    @endforeach
@endif
@foreach($layout['elements'] as $e)
    @continue(! $e['visible'])
    @if($e['type'] === 'shape')
        <div class="i" style="left: {{ $e['x'] }}mm; top: {{ $e['y'] }}mm; width: {{ $e['w'] }}mm; height: {{ $e['h'] }}mm; background: {{ $e['color'] }}; opacity: {{ $e['opacity'] }};{{ $e['shape'] === 'circle' ? ' border-radius: '.round(max($e['w'], $e['h']) / 2, 2).'mm;' : '' }}"></div>
    @elseif($e['type'] === 'image')
        @php
            $img = $uri($e['source']);
            if (! $img) continue;
            // Gambar dimuat utuh di dalam kotaknya dan diletakkan di tengah (sama dengan object-fit: contain).
            $w = $img['ratio'] ? min($e['w'], $e['h'] * $img['ratio']) : $e['w'];
            $h = $img['ratio'] ? $w / $img['ratio'] : $e['h'];
        @endphp
        <img class="i" src="{{ $img['src'] }}" alt="" style="left: {{ round($e['x'] + ($e['w'] - $w) / 2, 2) }}mm; top: {{ round($e['y'] + ($e['h'] - $h) / 2, 2) }}mm; width: {{ round($w, 2) }}mm; height: {{ round($h, 2) }}mm; opacity: {{ $e['opacity'] }};">
    @else
        @php $text = Cert::fill($e['text'], $values); @endphp
        @continue($text === null || trim($text) === '')
        <div class="t" style="left: {{ $e['x'] }}mm; top: {{ $e['y'] }}mm; width: {{ $e['w'] }}mm; font-family: {!! $e['font'] === 'times' ? "'Times-Roman', serif" : "'Carlito', 'DejaVu Sans', sans-serif" !!}; font-size: {{ $e['size'] }}pt;{{ $e['font'] === 'times' ? ' line-height: 1.61;' : '' }} font-weight: {{ $e['bold'] ? 'bold' : 'normal' }}; font-style: {{ $e['italic'] ? 'italic' : 'normal' }}; text-align: {{ $e['align'] }}; letter-spacing: {{ $e['spacing'] }}mm; color: {{ $e['color'] }};">{!! nl2br(e($text)) !!}</div>
    @endif
@endforeach
@if(! empty($sample))<div class="t" style="left: 0; top: 204mm; width: 297mm; text-align: center; font-family: 'Carlito', sans-serif; font-size: 8pt; color: #8A8A8A;">Document format preview. The participant data shown here is not real.</div>@endif
</body>
</html>
