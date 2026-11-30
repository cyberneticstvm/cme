@props(['profession'])
<svg {{ $attributes->merge(['viewBox' => '0 0 48 48', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.6', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true']) }}>
    @switch($profession)
        @case('doctor')
            <path d="M12 7v14a9 9 0 0 0 18 0V7M8 7h8m10 0h8M21 30v5a8 8 0 0 0 16 0v-6"/><circle cx="37" cy="25" r="4"/>
            @break
        @case('optometrist')
            <path d="M3 24s8-13 21-13 21 13 21 13-8 13-21 13S3 24 3 24Z"/><circle cx="24" cy="24" r="8"/><circle cx="24" cy="24" r="2"/><path d="M24 3v4m0 34v4"/>
            @break
        @case('speaker')
            <rect x="19" y="6" width="10" height="23" rx="5"/><path d="M14 21v3a10 10 0 0 0 20 0v-3M24 34v8m-6 0h12"/>
            @break
        @case('staff')
            <rect x="8" y="12" width="32" height="27" rx="4"/><path d="M19 12V8h10v4m-13 9h16m-16 8h9"/>
            @break
        @default
            <circle cx="12" cy="27" r="9"/><circle cx="36" cy="27" r="9"/><path d="M21 26h6M3 25l4-13h7m31 13-4-13h-7"/>
    @endswitch
</svg>
