
<?php

if (!function_exists('alaga_route_url')) {
    function alaga_route_url($path) {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');

        if ($base === '/' || $base === '.') {
            $base = '';
        }

        return $base . '/' . ltrim($path, '/');
    }
}

$active_page = 'dashboard';
$page_title = 'Barangay Health Dashboard';
$page_subtitle = 'Bacolod City Health District · Region VI';

$stats = $stats ?? [
    'total_mothers' => 0,
    'today_appointments' => 0,
    'compliance' => 0
];

$chart_data = $chartData ?? [];
$chart_max_height = 148;

$appointmentFollowUps = $appointmentFollowUps ?? [
    'overdue_count' => 0,
    'due_today_count' => 0,
    'missed_count' => 0,
    'appointments' => []
];

$quick_actions = [
    ['label' => 'Register Postpartum Mother', 'href' => '/registration', 'icon' => 'user-plus'],
    ['label' => 'Record Consultation', 'href' => '/consultations?new=1', 'icon' => 'clipboard'],
    ['label' => 'Schedule Appointment', 'href' => '/appointment?new=1', 'icon' => 'calendar'],
    ['label' => 'View MCP Tracker', 'href' => '/mcptracker', 'icon' => 'shield']
];

if (!function_exists('dash_icon')) {
    function dash_icon($name) {
        $icons = [
            'users' => '<path d="M9 12.5a3.25 3.25 0 1 0 0-6.5 3.25 3.25 0 0 0 0 6.5Z"/><path d="M3.5 19c0-2.9 2.5-5 5.5-5s5.5 2.1 5.5 5"/><path d="M16 7.2c1 .3 1.75 1.2 1.75 2.3 0 1.1-.75 2-1.75 2.3M18 19c0-2.3-1.5-4.1-3.5-4.8"/>',
            'calendar' => '<rect x="4" y="5.5" width="16" height="15" rx="2"/><path d="M8 3.5v4M16 3.5v4M4 10h16"/>',
            'shield' => '<path d="M12 3.5 19 6v6c0 4.5-3 7.5-7 8.5-4-1-7-4-7-8.5V6l7-2.5Z"/><path d="m9 12 2 2 4-4.5"/>',
            'user-plus' => '<circle cx="9" cy="8" r="3.25"/><path d="M3.5 20c0-3.2 2.5-5.5 5.5-5.5s5.5 2.3 5.5 5.5"/><path d="M18.5 8v5M16 10.5h5"/>',
            'clipboard' => '<rect x="5.5" y="4.5" width="13" height="16" rx="2"/><rect x="9" y="3" width="6" height="3" rx="1"/><path d="M8.5 11h7M8.5 14.5h7M8.5 18h4"/>',
            'bell' => '<path d="M6 17v-5.5a6 6 0 1 1 12 0V17l1.5 2h-15L6 17Z"/><path d="M10 21a2 2 0 0 0 4 0"/>'
        ];

        return $icons[$name] ?? '';
    }
}

$appointmentTiles = [
    [
        'label' => 'OVERDUE APPOINTMENTS',
        'count' => (int)($appointmentFollowUps['overdue_count'] ?? 0),
        'description' => 'Past due without a linked visit',
        'status' => 'overdue',
        'icon' => 'calendar',
        'color' => 'amber',
        'delta' => 'neutral-amber'
    ],
    [
        'label' => 'DUE TODAY',
        'count' => (int)($appointmentFollowUps['due_today_count'] ?? 0),
        'description' => 'Scheduled for today',
        'status' => 'due_today',
        'icon' => 'calendar',
        'color' => 'blue',
        'delta' => 'blue'
    ],
    [
        'label' => 'MISSED APPOINTMENTS',
        'count' => (int)($appointmentFollowUps['missed_count'] ?? 0),
        'description' => 'Review for follow-up',
        'status' => 'missed',
        'icon' => 'bell',
        'color' => 'amber',
        'delta' => 'neutral-amber'
    ]
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> · GABAY</title>

<link rel="stylesheet" href="<?= htmlspecialchars(alaga_route_url('/public/css/dashboard.css'), ENT_QUOTES, 'UTF-8') ?>?v=2">
<link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">

<style>
.appointment-tile {
    display: block;
    color: inherit;
    text-decoration: none;
    cursor: pointer;
    transition: transform .18s ease, box-shadow .18s ease;
}

.appointment-tile:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 18px rgba(15, 45, 75, .12);
}

.appointment-tile:focus-visible {
    outline: 3px solid #2879c7;
    outline-offset: 3px;
}
</style>

</head>
<body>

<div class="app-shell">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="content">

        <?php require __DIR__ . '/topbar.php'; ?>

        <section class="stat-grid">

            <div class="card stat-card">
                <div class="stat-head">
                    <span class="stat-label">TOTAL REGISTERED MOTHERS</span>
                    <span class="stat-icon blue">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= dash_icon('users') ?></svg>
                    </span>
                </div>

                <div class="stat-value"><?= (int)($stats['total_mothers'] ?? 0) ?></div>
                <div class="stat-delta up">Live database count</div>
            </div>

            <div class="card stat-card">
                <div class="stat-head">
                    <span class="stat-label">TODAY'S APPOINTMENTS</span>
                    <span class="stat-icon amber">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= dash_icon('calendar') ?></svg>
                    </span>
                </div>

                <div class="stat-value"><?= (int)($stats['today_appointments'] ?? 0) ?></div>
                <div class="stat-delta neutral-amber">Scheduled in the database</div>
            </div>

            <div class="card stat-card">
                <div class="stat-head">
                    <span class="stat-label">MCP COMPLIANCE</span>
                    <span class="stat-icon blue">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= dash_icon('shield') ?></svg>
                    </span>
                </div>

                <div class="stat-value"><?= number_format((float)($stats['compliance'] ?? 0), 1) ?>%</div>
                <div class="stat-delta blue">Calculated from registered records</div>
            </div>

        </section>

        <section class="stat-grid">

            <?php foreach ($appointmentTiles as $tile): ?>

                <a
                    class="card stat-card appointment-tile"
                    href="<?= htmlspecialchars(alaga_route_url('/appointment?status=' . $tile['status'])) ?>"
                    aria-label="<?= htmlspecialchars($tile['label'] . ': ' . $tile['count'] . '. View appointments') ?>"
                >
                    <div class="stat-head">
                        <span class="stat-label"><?= htmlspecialchars($tile['label']) ?></span>

                        <span class="stat-icon <?= htmlspecialchars($tile['color']) ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= dash_icon($tile['icon']) ?></svg>
                        </span>
                    </div>

                    <div class="stat-value"><?= $tile['count'] ?></div>

                    <div class="stat-delta <?= htmlspecialchars($tile['delta']) ?>">
                        <?= htmlspecialchars($tile['description']) ?>
                    </div>
                </a>

            <?php endforeach; ?>

        </section>

        <section class="main-grid">

            <div class="card chart-card">

                <div class="panel-header">
                    <p class="panel-title">Monthly Postnatal Consultations</p>
                    <p class="panel-sub">Bacolod Barangay Health Stations aggregate</p>
                </div>

                <div class="bar-chart">

                    <?php
                    $peak = max(1, ...array_map(
                        static fn($item) => (int)($item['value'] ?? 0),
                        $chart_data
                    ));

                    foreach ($chart_data as $c):
                        $value = (int)($c['value'] ?? 0);
                        $height = round(($value / $peak) * $chart_max_height);
                    ?>

                        <div class="bar-col">
                            <div class="bar" style="height: <?= $height ?>px;"></div>
                            <span class="bar-month"><?= htmlspecialchars((string)($c['month'] ?? '')) ?></span>
                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

            <div class="card quick-actions">

                <p class="panel-title">Quick Actions</p>

                <?php foreach ($quick_actions as $action): ?>

                    <a class="qa-btn" href="<?= htmlspecialchars(alaga_route_url($action['href'])) ?>">

                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <?= dash_icon($action['icon']) ?>
                        </svg>

                        <span><?= htmlspecialchars($action['label']) ?></span>

                    </a>

                <?php endforeach; ?>

            </div>

        </section>

    </main>

</div>

</body>
</html>
