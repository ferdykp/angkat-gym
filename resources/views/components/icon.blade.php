@props(['name', 'class' => 'size-6', 'stroke' => 1.8, 'duo' => false])
@php
    // Angkat icon set: 24px grid, round caps. An entry is either the line drawing, or
    // [line drawing, tint shapes]; with :duo="true" the tint shapes are filled softly
    // behind the lines (active tabs, empty states, highlights).
    static $paths = [
        // Navigation
        'dumbbell' => ['<path d="M2.5 10v4M21.5 10v4M7.5 12h9"/><rect x="4.5" y="6.5" width="3" height="11" rx="1.2"/><rect x="16.5" y="6.5" width="3" height="11" rx="1.2"/>', '<rect x="4.5" y="6.5" width="3" height="11" rx="1.2"/><rect x="16.5" y="6.5" width="3" height="11" rx="1.2"/>'],
        'pencil' => ['<path d="M15.5 4.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/><path d="m13.5 6.5 3 3"/>', '<path d="M15.5 4.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>'],
        'book' => ['<path d="M4 19V5.5A2.5 2.5 0 0 1 6.5 3H20v14H6.5A2.5 2.5 0 0 0 4 19.5 2.5 2.5 0 0 0 6.5 22H20v-5"/><path d="M8 7.5h8M8 11h5"/>', '<path d="M4 19V5.5A2.5 2.5 0 0 1 6.5 3H20v14H6.5A2.5 2.5 0 0 0 4 19.5Z"/>'],
        'chart' => ['<path d="M3.5 20.5h17"/><rect x="5" y="11" width="3.5" height="6.5" rx="1"/><rect x="10.25" y="5" width="3.5" height="12.5" rx="1"/><rect x="15.5" y="8.5" width="3.5" height="9" rx="1"/>', '<rect x="5" y="11" width="3.5" height="6.5" rx="1"/><rect x="10.25" y="5" width="3.5" height="12.5" rx="1"/><rect x="15.5" y="8.5" width="3.5" height="9" rx="1"/>'],
        'user' => ['<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>', '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0Z"/>'],
        'list' => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',

        // Actions
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'filter' => '<path d="M4 6h16M7 12h10M10.5 18h3"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-up' => '<path d="m18 15-6-6-6 6"/>',
        'arrow-up' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'arrow-down' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'more' => '<circle cx="5.5" cy="12" r="1.3" fill="currentColor"/><circle cx="12" cy="12" r="1.3" fill="currentColor"/><circle cx="18.5" cy="12" r="1.3" fill="currentColor"/>',
        'play' => ['<path d="M7.5 5.2v13.6a1 1 0 0 0 1.5.9l10.6-6.8a1 1 0 0 0 0-1.8L9 4.3a1 1 0 0 0-1.5.9Z"/>', '<path d="M7.5 5.2v13.6a1 1 0 0 0 1.5.9l10.6-6.8a1 1 0 0 0 0-1.8L9 4.3a1 1 0 0 0-1.5.9Z"/>'],
        'pause' => '<rect x="6.5" y="5" width="3.5" height="14" rx="1.2"/><rect x="14" y="5" width="3.5" height="14" rx="1.2"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12.2a2 2 0 0 0 2 1.8h6a2 2 0 0 0 2-1.8L18 7M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'copy' => '<rect x="8" y="8" width="12" height="12" rx="2.5"/><path d="M16 8V6.5A2.5 2.5 0 0 0 13.5 4h-7A2.5 2.5 0 0 0 4 6.5v7A2.5 2.5 0 0 0 6.5 16H8"/>',
        'grip' => '<circle cx="9" cy="6" r="1.1" fill="currentColor"/><circle cx="15" cy="6" r="1.1" fill="currentColor"/><circle cx="9" cy="12" r="1.1" fill="currentColor"/><circle cx="15" cy="12" r="1.1" fill="currentColor"/><circle cx="9" cy="18" r="1.1" fill="currentColor"/><circle cx="15" cy="18" r="1.1" fill="currentColor"/>',
        'swap' => '<path d="M7 4 3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'download' => '<path d="M12 4v11m0 0-4.5-4.5M12 15l4.5-4.5M4.5 19.5h15"/>',
        'upload' => '<path d="M12 16V5m0 0L7.5 9.5M12 5l4.5 4.5M4.5 19.5h15"/>',
        'logout' => '<path d="M14.5 4H17a2.5 2.5 0 0 1 2.5 2.5v11A2.5 2.5 0 0 1 17 20h-2.5M10 16.5 5.5 12 10 7.5M5.5 12h10"/>',
        'refresh' => '<path d="M20 12a8 8 0 0 1-14 5.3L4 15.5M4 12a8 8 0 0 1 14-5.3L20 8.5M20 4v4.5h-4.5M4 20v-4.5h4.5"/>',
        'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="M10.6 5.6A9 9 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-2.5 3.3M6.6 6.9C4 8.6 2.5 12 2.5 12S6 18.5 12 18.5c1.7 0 3.2-.5 4.5-1.2M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18"/>',
        'camera' => '<path d="M4 8.5A1.5 1.5 0 0 1 5.5 7h2l1.5-2.5h6L16.5 7h2A1.5 1.5 0 0 1 20 8.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5Z"/><circle cx="12" cy="12.5" r="3.5"/>',

        // Training
        'clock' => ['<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>', '<circle cx="12" cy="12" r="8.5"/>'],
        'timer' => ['<circle cx="12" cy="13.5" r="7.5"/><path d="M12 10v3.5l2 2M9.5 2.5h5M19 6l-1.5 1.5"/>', '<circle cx="12" cy="13.5" r="7.5"/>'],
        'flame' => ['<path d="M12 21.5c3.9 0 6.5-2.6 6.5-6.3 0-3.9-2.8-6.3-4-9.7-1.9 1.4-2.8 3.3-2.9 5.2-.9-1-1.6-2.2-1.6-3.7C7.7 9 5.5 11.8 5.5 15.2c0 3.7 2.6 6.3 6.5 6.3Z"/><path d="M12 21.5c-1.6 0-2.8-1.1-2.8-2.7 0-1.8 1.5-2.7 2.3-4.3 1.4 1.1 3.3 2.3 3.3 4.3 0 1.6-1.2 2.7-2.8 2.7Z"/>', '<path d="M12 21.5c3.9 0 6.5-2.6 6.5-6.3 0-3.9-2.8-6.3-4-9.7-1.9 1.4-2.8 3.3-2.9 5.2-.9-1-1.6-2.2-1.6-3.7C7.7 9 5.5 11.8 5.5 15.2c0 3.7 2.6 6.3 6.5 6.3Z"/>'],
        'trophy' => ['<path d="M7 4h10v5.5a5 5 0 0 1-10 0Z"/><path d="M17 5.5h2.5v1.5A3.5 3.5 0 0 1 16.4 10.5M7 5.5H4.5V7a3.5 3.5 0 0 0 3.1 3.5M12 14.5V18M8.5 20.5h7M9.5 18h5"/>', '<path d="M7 4h10v5.5a5 5 0 0 1-10 0Z"/>'],
        'medal' => ['<circle cx="12" cy="15" r="5.5"/><path d="M8.5 10.7 5.5 3h4l2.5 5 2.5-5h4l-3 7.7M12 12.8l.8 1.5 1.7.3-1.2 1.2.3 1.7-1.6-.8-1.6.8.3-1.7-1.2-1.2 1.7-.3Z"/>', '<circle cx="12" cy="15" r="5.5"/>'],
        'calendar' => ['<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/>', '<path d="M3.5 7.5A2.5 2.5 0 0 1 6 5h12a2.5 2.5 0 0 1 2.5 2.5V10h-17Z"/>'],
        'layers' => ['<path d="m12 3.5 8.5 4.5-8.5 4.5L3.5 8Z"/><path d="m3.5 12 8.5 4.5 8.5-4.5M3.5 16l8.5 4.5 8.5-4.5"/>', '<path d="m12 3.5 8.5 4.5-8.5 4.5L3.5 8Z"/>'],
        'body' => ['<circle cx="12" cy="4.5" r="2.2"/><path d="M5.5 8.5h13M12 8.5v5.5M9 21l3-7 3 7M7.5 8.5 6 14M16.5 8.5 18 14"/>', '<circle cx="12" cy="4.5" r="2.2"/>'],
        'scale' => ['<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><path d="M8 10a5 5 0 0 1 8 0M12 10l1.5-2"/>', '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/>'],
        'ruler' => ['<path d="m3.5 16.5 13-13 4 4-13 13Z"/><path d="m7.5 12.5 2 2M10.5 9.5l1.5 1.5M13.5 6.5l2 2"/>', '<path d="m3.5 16.5 13-13 4 4-13 13Z"/>'],
        'trending-up' => '<path d="m3.5 17 6-6 4 4 7-7M15 8h5.5v5.5"/>',
        'history' => '<path d="M4 12a8 8 0 1 0 2.4-5.7L4 8.5M4 4v4.5h4.5M12 8v4l3 2"/>',
        'note' => ['<rect x="5" y="3.5" width="14" height="17" rx="2.5"/><path d="M9 8.5h6M9 12h6M9 15.5h3.5"/>', '<rect x="5" y="3.5" width="14" height="17" rx="2.5"/>'],
        'target' => ['<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r=".8" fill="currentColor"/>', '<circle cx="12" cy="12" r="4.5"/>'],
        'bolt' => ['<path d="M13 2.5 5 13.5h6l-1 8 8-11h-6Z"/>', '<path d="M13 2.5 5 13.5h6l-1 8 8-11h-6Z"/>'],
        'heart' => ['<path d="M12 20s-8.5-5.2-8.5-11a4.8 4.8 0 0 1 8.5-3 4.8 4.8 0 0 1 8.5 3c0 5.8-8.5 11-8.5 11Z"/>', '<path d="M12 20s-8.5-5.2-8.5-11a4.8 4.8 0 0 1 8.5-3 4.8 4.8 0 0 1 8.5 3c0 5.8-8.5 11-8.5 11Z"/>'],
        'star' => ['<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9Z"/>', '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9Z"/>'],
        'sparkle' => ['<path d="M11 3.5c.7 4.4 2.1 5.8 6.5 6.5-4.4.7-5.8 2.1-6.5 6.5-.7-4.4-2.1-5.8-6.5-6.5 4.4-.7 5.8-2.1 6.5-6.5ZM18.5 15c.3 1.9.9 2.5 2.8 2.8-1.9.3-2.5.9-2.8 2.8-.3-1.9-.9-2.5-2.8-2.8 1.9-.3 2.5-.9 2.8-2.8Z"/>', '<path d="M11 3.5c.7 4.4 2.1 5.8 6.5 6.5-4.4.7-5.8 2.1-6.5 6.5-.7-4.4-2.1-5.8-6.5-6.5 4.4-.7 5.8-2.1 6.5-6.5Z"/>'],
        'sprout' => ['<path d="M12 21v-8.5M12 12.5c0-4 2.8-7 8-7 0 5-3 7-8 7ZM12 14.5c0-3-2.5-5.5-7.5-5.5 0 4 2.5 5.5 7.5 5.5Z"/>', '<path d="M12 12.5c0-4 2.8-7 8-7 0 5-3 7-8 7Z"/>'],
        'crown' => ['<path d="M4 8.5 8 12l4-6.5 4 6.5 4-3.5-1.8 10H5.8Z"/>', '<path d="M4 8.5 8 12l4-6.5 4 6.5 4-3.5-1.8 10H5.8Z"/>'],
        'shield' => ['<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8 7.5 9.5 4.3-1.5 7.5-4.9 7.5-9.5V6Z"/><path d="m9 12 2 2 4-4"/>', '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8 7.5 9.5 4.3-1.5 7.5-4.9 7.5-9.5V6Z"/>'],
        'alert' => ['<path d="M10.3 4.2 2.8 17.5A2 2 0 0 0 4.5 20.5h15a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0Z"/><path d="M12 9.5v4M12 17h.01"/>', '<path d="M10.3 4.2 2.8 17.5A2 2 0 0 0 4.5 20.5h15a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0Z"/>'],
        'mars' => '<circle cx="10" cy="14" r="5.5"/><path d="M14 10l6-6M15 4h5v5"/>',
        'venus' => '<circle cx="12" cy="9" r="5.5"/><path d="M12 14.5V21M9 18h6"/>',
        'smile' => ['<circle cx="12" cy="12" r="8.5"/><path d="M8.5 14a4 4 0 0 0 7 0M9 9.5h.01M15 9.5h.01"/>', '<circle cx="12" cy="12" r="8.5"/>'],
        'home' => ['<path d="M4 10.5 12 4l8 6.5V19a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19Z"/><path d="M10 20.5v-5h4v5"/>', '<path d="M4 10.5 12 4l8 6.5V19a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19Z"/>'],
        'building' => ['<rect x="4.5" y="3" width="15" height="18" rx="2"/><path d="M9 7.5h1M14 7.5h1M9 11.5h1M14 11.5h1M9 15.5h1M14 15.5h1"/>', '<rect x="4.5" y="3" width="15" height="18" rx="2"/>'],

        // Settings & system
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
        'globe' => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5a13 13 0 0 1 0 17M12 3.5a13 13 0 0 0 0 17"/>',
        'moon' => ['<path d="M19.5 14.5A7.5 7.5 0 0 1 9.5 4.5a7.5 7.5 0 1 0 10 10Z"/>', '<path d="M19.5 14.5A7.5 7.5 0 0 1 9.5 4.5a7.5 7.5 0 1 0 10 10Z"/>'],
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M2.5 12h2M19.5 12h2M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/>',
        'lock' => '<rect x="5" y="10.5" width="14" height="10" rx="2.5"/><path d="M8.5 10.5V7.5a3.5 3.5 0 0 1 7 0v3M12 14.5v2"/>',
        'mail' => '<rect x="3.5" y="5" width="17" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>',
        'droplet' => ['<path d="M12 3.5c3.3 4 6 7.3 6 10.6a6 6 0 0 1-12 0c0-3.3 2.7-6.6 6-10.6Z"/>', '<path d="M12 3.5c3.3 4 6 7.3 6 10.6a6 6 0 0 1-12 0c0-3.3 2.7-6.6 6-10.6Z"/>'],
        'share' => '<path d="M12 3.5v11M7.5 8 12 3.5 16.5 8"/><path d="M5 12.5v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6"/>',
        'bell' => '<path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 8 2.5 8h-17S6 15 6 9M10.3 20.5a1.9 1.9 0 0 0 3.4 0"/>',
        'volume' => '<path d="M11 5.5 6.5 9H3.5v6h3l4.5 3.5Z"/><path d="M15.5 9a4.5 4.5 0 0 1 0 6M18.5 6a8.5 8.5 0 0 1 0 12"/>',
        'vibrate' => '<rect x="8" y="4" width="8" height="16" rx="2"/><path d="M4.5 8.5v7M19.5 8.5v7M2 10.5v3M22 10.5v3"/>',
        'smartphone' => '<rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M11 18.5h2"/>',
        'wifi-off' => '<path d="M3 3l18 18M8.5 16.5a5 5 0 0 1 7 0M5 13a10 10 0 0 1 5.2-2.8M19 13a10 10 0 0 0-2.3-1.7M2 9a15 15 0 0 1 4.2-2.6M22 9a15 15 0 0 0-11-3.9M12 20h.01"/>',
        'help' => '<circle cx="12" cy="12" r="8.5"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.4M12 16.5h.01"/>',
    ];
    $icon = $paths[$name] ?? '';
    [$line, $tint] = is_array($icon) ? $icon : [$icon, null];
@endphp
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">@if ($duo && $tint)<g fill="currentColor" stroke="none" opacity=".2">{!! $tint !!}</g>@endif{!! $line !!}</svg>
