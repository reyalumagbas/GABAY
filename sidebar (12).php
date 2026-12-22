
<?php

if (!isset($active_page)) {
    $active_page = '';
}

$nav_items = [
    'dashboard' => [
        'label' => 'Dashboard',
        'href' => '/dashboard',
        'icon' => 'home'
    ],
    'registration' => [
        'label' => 'Patient Registration',
        'href' => '/registration',
        'icon' => 'user-plus'
    ],
    'patients' => [
        'label' => 'Patient Search',
        'href' => '/patients',
        'icon' => 'mother'
    ],
    'newborns' => [
        'label' => 'Newborn Records',
        'href' => '/newborns',
        'icon' => 'baby'
    ],
    'baby-immunizations' => [
        'label' => 'Baby Immunizations',
        'href' => '/baby-immunizations',
        'icon' => 'syringe'
    ],
    'consultations' => [
        'label' => 'Consultations',
        'href' => '/consultations',
        'icon' => 'clipboard'
    ],
    'mcp-tracker' => [
        'label' => 'MCP Tracker',
        'href' => '/mcptracker',
        'icon' => 'shield'
    ],
    'appointments' => [
        'label' => 'Appointments',
        'href' => '/appointment',
        'icon' => 'calendar'
    ],
    'reports' => [
        'label' => 'Reports',
        'href' => '/report',
        'icon' => 'bar-chart'
    ],
    'app-qr-code' => [
        'label' => 'App QR Code',
        'href' => '/download',
        'icon' => 'qr-code'
    ]
];

if (!function_exists('gabay_url')) {
    function gabay_url($path)
    {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');

        if ($base === '/' || $base === '.') {
            $base = '';
        }

        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('gabay_icon')) {
    function gabay_icon($name)
    {
        $icons = [
            'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>',
            'user-plus' => '<circle cx="9" cy="8" r="3.25"/><path d="M3.5 20c0-3.2 2.5-5.5 5.5-5.5s5.5 2.3 5.5 5.5"/><path d="M18.5 8v5M16 10.5h5"/>',
            'clipboard' => '<rect x="5.5" y="4.5" width="13" height="16" rx="2"/><rect x="9" y="3" width="6" height="3" rx="1"/><path d="M8.5 11h7M8.5 14.5h7M8.5 18h4"/>',
            'shield' => '<path d="M12 3.5 19 6v6c0 4.5-3 7.5-7 8.5-4-1-7-4-7-8.5V6l7-2.5Z"/><path d="m9 12 2 2 4-4.5"/>',
            'calendar' => '<rect x="4" y="5.5" width="16" height="15" rx="2"/><path d="M8 3.5v4M16 3.5v4M4 10h16"/>',
            'bar-chart' => '<path d="M5 20V13M11 20V7M17 20v-9M4 20h16"/>',
            'mother' => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 20v-1.2A5 5 0 018.5 14h1A5 5 0 0114.5 18.8V20"/><circle cx="17" cy="9" r="2.6"/><path d="M15.5 14.3A4 4 0 0121 18v2"/>',
            'baby' => '<circle cx="12" cy="7" r="4"/><path d="M8 12h8a4 4 0 0 1 4 4v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a4 4 0 0 1 4-4Z"/><path d="M9 16h.01M15 16h.01M10 9h4"/>',
            'syringe' => '<path d="m18 2 4 4"/><path d="m17 7 3-3"/><path d="m3 21 6-6"/><path d="m9 15-3-3 8-8 6 6-8 8-3-3Z"/><path d="m12 6 6 6"/><path d="m7 10 3 3"/>',
            'qr-code' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="5" y="5" width="3" height="3" rx=".3"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="16" y="5" width="3" height="3" rx=".3"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="5" y="16" width="3" height="3" rx=".3"/><path d="M14 14h3v3h-3zM20 14v3M14 20h3M20 20h1M17 17h3"/>'
        ];

        return $icons[$name] ?? '';
    }
}
?>

<aside class="sidebar">
    <div class="sidebar-brand">
        <span class="brand-mark brand-logo-image">
            <img
                src="<?= htmlspecialchars(gabay_url('/public/images/gabay_logo.png'), ENT_QUOTES, 'UTF-8') ?>"
                alt="GABAY Logo"
            >
        </span>

        <span class="brand-text">
            <span class="brand-name">GABAY</span>
            <span class="brand-sub">POSTNATAL &amp; MCP</span>
        </span>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <?php foreach ($nav_items as $key => $item): ?>
                <li>
                    <a
                        href="<?= htmlspecialchars(gabay_url($item['href']), ENT_QUOTES, 'UTF-8') ?>"
                        class="nav-link<?= $active_page === $key ? ' active' : '' ?>"
                        <?= $active_page === $key ? 'aria-current="page"' : '' ?>
                    >
                        <svg
                            class="nav-icon"
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <?= gabay_icon($item['icon']) ?>
                        </svg>

                        <span>
                            <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <a
            href="<?= htmlspecialchars(gabay_url('/logout'), ENT_QUOTES, 'UTF-8') ?>"
            class="logout-button"
        >
            <svg
                width="22"
                height="22"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>

            <span>Logout</span>
        </a>
    </div>
</aside>
