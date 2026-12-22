<?php

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function old(array $old, string $key, string $default = ''): string
{
    return e($old[$key] ?? $default);
}

function fieldError(array $errors, string $key): ?string
{
    return $errors[$key] ?? null;
}

function fieldClass(array $errors, string $key): string
{
    return isset($errors[$key]) ? 'field invalid' : 'field';
}


 
function initials(string $name): string
{
    $name = preg_replace(
        '/^(Dr|Mr|Mrs|Ms)\.?\s+/i',
        '',
        trim($name)
    );

    $parts = preg_split('/\s+/', $name);

    $letters = array_map(
        fn($p) => mb_strtoupper(mb_substr($p, 0, 1)),
        array_slice($parts, 0, 2)
    );

    return implode('', $letters);
}


function icon(string $name): string
{
    $paths = [

        'home' =>
            '<path d="M4 11l8-7 8 7"/>
             <path d="M6 10v9a1 1 0 001 1h4v-6h2v6h4a1 1 0 001-1v-9"/>',

        'records' =>
            '<path d="M6 4h9l3 3v13a1 1 0 01-1 1H6a1 1 0 01-1-1V5a1 1 0 011-1z"/>
             <path d="M9 12h6M9 16h6"/>',

        'schedule' =>
            '<rect x="4" y="5" width="16" height="15" rx="2"/>
             <path d="M4 9h16M8 3v4M16 3v4"/>',

        'health' =>
            '<path d="M4 12h4l2-5 4 10 2-5h4"/>',

        'settings' =>
            '<circle cx="12" cy="12" r="3"/>
             <path d="M19.4 13a7.97 7.97 0 000-2l2-1.5-2-3.4-2.3.9a8 8 0 00-1.7-1L15 3h-4l-.4 2.9a8 8 0 00-1.7 1l-2.3-.9-2 3.4L6.6 11a7.97 7.97 0 000 2l-2 1.5 2 3.4 2.3-.9a8 8 0 001.7 1L11 21h4l.4-2.9a8 8 0 001.7-1l2.3.9 2-3.4-2-1.5z"/>',

        'search' =>
            '<circle cx="11" cy="11" r="7"/>
             <path d="M21 21l-4.3-4.3"/>',

        'bell' =>
            '<path d="M6 9a6 6 0 1112 0c0 4 1.5 5.5 1.5 5.5H4.5S6 13 6 9z"/>
             <path d="M10 19a2 2 0 004 0"/>',

        'help' =>
            '<circle cx="12" cy="12" r="9"/>
             <path d="M9.5 9a2.5 2.5 0 115 .5c0 1.5-2.5 1.5-2.5 3.2"/>
             <circle cx="12" cy="16.7" r=".4" fill="currentColor"/>',

        'download' =>
            '<path d="M12 4v11M8 11l4 4 4-4"/>
             <path d="M5 19h14"/>',

        'chevron-down' =>
            '<path d="M6 9l6 6 6-6"/>',

        'dots' =>
            '<circle cx="12" cy="5" r="1.3" fill="currentColor" stroke="none"/>
             <circle cx="12" cy="12" r="1.3" fill="currentColor" stroke="none"/>
             <circle cx="12" cy="19" r="1.3" fill="currentColor" stroke="none"/>',

        'chat' =>
            '<path d="M4 5h16v11H8l-4 4V5z"/>',

        'alert' =>
            '<path d="M12 3l10 18H2L12 3z"/>
             <path d="M12 10v4M12 17.5h.01"/>',

        'info' =>
            '<circle cx="12" cy="12" r="9"/>
             <path d="M12 11v5M12 8h.01"/>',

        'users' =>
            '<circle cx="9" cy="8" r="3.2"/>
             <path d="M3.5 20v-1.2A5 5 0 018.5 14h1A5 5 0 0114.5 18.8V20"/>
             <circle cx="17" cy="9" r="2.6"/>
             <path d="M15.5 14.3A4 4 0 0121 18v2"/>',

        'check' =>
            '<circle cx="12" cy="12" r="9"/>
             <path d="M8.5 12.5l2.3 2.3L16 9.5"/>',

        'flask' =>
            '<path d="M9 3h6M10 3v6l-5 9a2 2 0 002 3h10a2 2 0 002-3l-5-9V3"/>',

        'clock' =>
            '<circle cx="12" cy="12" r="9"/>
             <path d="M12 7v5l3.5 2"/>',

        'arrow-up' =>
            '<path d="M12 19V5M6 11l6-6 6 6"/>',

        'view' =>
            '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/>
             <circle cx="12" cy="12" r="3"/>',

        'plus' =>
            '<path d="M12 5v14M5 12h14"/>',

        'dashboard' =>
            '<rect x="3" y="3" width="7" height="7"/>
             <rect x="14" y="3" width="7" height="7"/>
             <rect x="3" y="14" width="7" height="7"/>
             <rect x="14" y="14" width="7" height="7"/>',

        'mother' =>
            '<circle cx="12" cy="7" r="4"/>
             <path d="M5.5 21a6.5 6.5 0 0113 0"/>',

        'calendar' =>
            '<rect x="3" y="4" width="18" height="18" rx="2"/>
             <line x1="16" y1="2" x2="16" y2="6"/>
             <line x1="8" y1="2" x2="8" y2="6"/>
             <line x1="3" y1="10" x2="21" y2="10"/>',

        'clipboard' =>
            '<rect x="5" y="4" width="14" height="18" rx="2"/>
             <path d="M9 4V2h6v2"/>
             <line x1="9" y1="10" x2="15" y2="10"/>
             <line x1="9" y1="14" x2="15" y2="14"/>
             <line x1="9" y1="18" x2="13" y2="18"/>',

        'heart' =>
            '<path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 000-7.78z"/>',

        'logout' =>
            '<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
             <polyline points="16 17 21 12 16 7"/>
             <line x1="21" y1="12" x2="9" y2="12"/>',

        'arrow-right' =>
            '<line x1="5" y1="12" x2="19" y2="12"/>
             <polyline points="12 5 19 12 12 19"/>'
    ];

    $body = $paths[$name] ?? '';

    return '<svg class="icon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">'
                . $body .
           '</svg>';
}