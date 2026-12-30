@php
    $thumbSvg = 'data:image/svg+xml,' . rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="450" viewBox="0 0 800 450">' .
        '<rect width="800" height="450" fill="#EAEEF3"/>' .
        '<rect x="290" y="135" width="220" height="180" rx="16" fill="none" stroke="#94A3B8" stroke-width="12"/>' .
        '<circle cx="446" cy="194" r="20" fill="#94A3B8"/>' .
        '<path d="M308 296 L378 214 L428 270 L460 236 L494 296 Z" fill="#94A3B8"/>' .
        '</svg>'
    );
@endphp
<img
    src="{{ $thumbSvg }}"
    alt="Placeholder gambar {{ $alt ?? 'Beasiswa' }}"
    width="{{ $width ?? 320 }}"
    height="{{ $height ?? 210 }}"
    class="w-full h-full object-cover object-center block {{ $class ?? '' }}"
>
