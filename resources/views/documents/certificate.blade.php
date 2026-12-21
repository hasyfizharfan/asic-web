{{-- KF-27: sertifikat. Alasnya template unggahan panitia (atau desain bawaan); letak isian, tanda tangan, dan stempel
     diatur di Admin > Desain dokumen > Sertifikat (App\Support\CertificateLayout). Posisi memakai milimeter. --}}
@php
    use App\Support\CertificateLayout as Cert;
    $layout = $layout ?? Cert::current();
    $values = Cert::values(get_defined_vars());
    $uri = function (string $source): ?array {
        $data = Cert::image($source);
        if ($data === null) return null;
        $size = @getimagesizefromstring($data);
        return ['src' => 'data:'.($size['mime'] ?? 'image/svg+xml').';base64,'.base64_encode($data), 'ratio' => $size && $size[1] ? $size[0] / $size[1] : null];
    };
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
@if($layout['template'] && ($bg = $uri($layout['template'])))
    <img class="bg" src="{{ $bg['src'] }}" style="left: 0; top: 0; width: {{ $layout['width'] }}mm; height: {{ $layout['height'] }}mm;" alt="">
@else
    <div class="f" style="left: 8mm; top: 8mm; width: 279.2mm; height: 192.2mm; border: 0.9mm solid #0A4527;"></div>
    <div class="f" style="left: 10mm; top: 10mm; width: 276.3mm; height: 189.3mm; border: 0.35mm solid #0A4527;"></div>
@endif
@foreach($layout['elements'] as $e)
    @continue(! $e['visible'])
    @if($e['type'] === 'image')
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
        @php $size = Cert::fit($e, $text); $top = $e['y'] + ($e['size'] - $size) * 0.352778 * 0.95; @endphp
        <div class="t" style="left: {{ $e['x'] }}mm; top: {{ round($top, 2) }}mm; width: {{ $e['w'] }}mm; font-family: {!! $e['font'] === 'times' ? "'Times-Roman', serif" : "'Carlito', 'DejaVu Sans', sans-serif" !!}; font-size: {{ $size }}pt;{{ $e['font'] === 'times' ? ' line-height: 1.61;' : '' }} font-weight: {{ $e['bold'] ? 'bold' : 'normal' }}; font-style: {{ $e['italic'] ? 'italic' : 'normal' }}; text-align: {{ $e['align'] }}; letter-spacing: {{ $e['spacing'] }}mm; color: {{ $e['color'] }};">{{ $text }}</div>
    @endif
@endforeach
@if(! empty($sample) && ! $layout['template'])<div class="t" style="left: 0; top: 204mm; width: 297mm; text-align: center; font-family: 'Carlito', sans-serif; font-size: 8pt; color: #8A8A8A;">Document format preview. The participant data shown here is not real.</div>@endif
</body>
</html>
