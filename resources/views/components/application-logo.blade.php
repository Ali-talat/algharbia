@props(['variant' => 'default'])
@php
    $m = 'gharbia-mask-'.uniqid();
    $pdfVariant = $variant === 'pdf';
    $coloredVariant = $pdfVariant || $variant === 'colored';
    $bodyColor = $coloredVariant ? '#167d69' : '#fff';
    $tailColor = $coloredVariant ? '#e6a51e' : '#f2b630';
    $footColor = $coloredVariant ? '#e6a51e' : '#fff';
@endphp
<svg xmlns="http://www.w3.org/2000/svg"
     viewBox="22 14 156 176"
     @if($pdfVariant) width="36" height="36" @endif
     {{ $attributes }}
     role="img"
     aria-label="الغربية للدواجن">
  <mask id="{{ $m }}" maskUnits="userSpaceOnUse" x="0" y="0" width="190" height="180">
    <rect width="190" height="180" fill="#fff"/>
    <path d="M36 98C42 82 54 76 58 62C56 80 46 88 36 98Z" fill="#000"/>
    <circle cx="62" cy="36" r="2" fill="#000"/>
  </mask>
  <g fill="{{ $bodyColor }}" mask="url(#{{ $m }})">
    <path d="M62 38C76 40 74 62 72 78C70 100 96 112 98 150C82 138 66 140 50 132C28 120 26 96 40 80C52 66 52 52 62 38Z"/>
    <path d="M52 39C50 28 58 28 60 31C61 20 70 22 69 29C76 23 84 29 76 33C80 37 74 40 70 38C68 46 58 50 54 48Z"/>
    <path d="M53 35L43 39L54 42Z"/>
  </g>
  <path d="M92 125C78 62 110 34 138 38C172 46 172 100 150 134C156 100 150 74 130 72C108 72 104 96 108 134Z" fill="{{ $tailColor }}"/>
  <path d="M118 132C112 102 122 86 134 90C146 96 142 114 134 128C136 108 128 98 118 132Z" fill="{{ $bodyColor }}"/>
  <g fill="{{ $footColor }}">
    <ellipse cx="66" cy="172" rx="9" ry="12"/>
    <ellipse cx="92" cy="168" rx="12" ry="16"/>
    <ellipse cx="118" cy="172" rx="9" ry="12"/>
  </g>
</svg>