<?php

$logs = $logs ?? [];
$statistics = $statistics ?? [];
$statusFilter = $statusFilter ?? '';
$roleFilter = $roleFilter ?? '';
$searchFilter = $searchFilter ?? '';
$error = $error ?? '';

function logEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Activity Logs | GABAY</title>

    
<style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #f0f5ff;
        color: #263b59;
    }

    .header {
        background: #ffffff;
        border-bottom: 1px solid #dbe6f5;
        padding: 22px 35px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
    }

    .brand {
        font-size: 24px;
        font-weight: bold;
        color: #2563eb;
    }

    .subtitle {
        font-size: 12px;
        color: #7186a5;
        margin-top: 5px;
    }

    .back {
        background: #e6efff;
        color: #2456b4;
        text-decoration: none;
        padding: 12px 18px;
        border-radius: 10px;
        font-weight: bold;
    }

    .back:hover {
        background: #d5e5ff;
    }

    .container {
        max-width: 1400px;
        margin: auto;
        padding: 35px 25px;
    }

    h1 {
        margin: 0 0 8px;
        font-size: 28px;
        color: #183b70;
    }

    .description {
        color: #7186a5;
        margin-bottom: 28px;
    }

    .stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 18px;
        margin-bottom: 28px;
    }

    .stat {
        background: #ffffff;
        border: 1px solid #dbe6f5;
        padding: 22px;
        border-radius: 15px;
        box-shadow: 0 3px 12px rgba(37, 99, 235, 0.04);
    }

    .stat-label {
        font-size: 13px;
        color: #7186a5;
    }

    .stat-value {
        font-size: 29px;
        font-weight: bold;
        margin-top: 12px;
        color: #2563eb;
    }

    .panel {
        background: #ffffff;
        border: 1px solid #dbe6f5;
        border-radius: 15px;
        padding: 22px;
        box-shadow: 0 3px 12px rgba(37, 99, 235, 0.04);
    }

    .filters {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 22px;
    }

    input,
    select,
    button {
        border-radius: 9px;
        padding: 12px;
        font-size: 14px;
    }

    input,
    select {
        border: 1px solid #ccdbef;
        background: #ffffff;
        color: #263b59;
    }

    input {
        flex: 1;
        min-width: 190px;
    }

    input:focus,
    select:focus {
        outline: 2px solid #93b7ff;
        outline-offset: 1px;
    }

    button {
        border: none;
        background: #2563eb;
        color: #ffffff;
        cursor: pointer;
        font-weight: 600;
    }

    button:hover {
        background: #1d4ed8;
    }

    .table-wrap {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        min-width: 850px;
    }

    th {
        background: #eaf2ff;
        color: #2456a6;
        text-align: left;
        padding: 14px;
        font-size: 13px;
    }

    td {
        padding: 15px 14px;
        border-bottom: 1px solid #e8eef8;
        font-size: 13px;
    }

    tbody tr:hover {
        background: #f7faff;
    }

    .status {
        display: inline-block;
        padding: 7px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
    }

    .success {
        background: #e8f7ee;
        color: #23854b;
    }

    .failed {
        background: #fde9ed;
        color: #c34661;
    }

    .empty {
        text-align: center;
        padding: 35px;
        color: #7186a5;
    }

    .error {
        color: #b42342;
        margin-bottom: 20px;
    }

    @media (max-width: 750px) {
        .stats {
            grid-template-columns: repeat(2, 1fr);
        }

        .container {
            padding: 20px 12px;
        }

        .header {
            padding: 20px;
        }
    }
</style>

</head>
<body>

<header class="header">
    <div>
        <div class="brand">GABAY</div>
        <div class="subtitle">POSTNATAL CARE & MCP</div>
    </div>

    <a class="back" href="/admin">
        Back to Dashboard
    </a>
</header>

<main class="container">

    <h1>Login Activity Logs</h1>

    <p class="description">
        Monitor login activity across the GABAY website
        and mothers' mobile application.
    </p>

    <?php if ($error !== ''): ?>
        <p class="error">
            <?= logEscape($error) ?>
        </p>
    <?php endif; ?>

    <div class="stats">
        <div class="stat">
            <div class="stat-label">Total Login Attempts</div>
            <div class="stat-value">
                <?= (int) ($statistics['total'] ?? 0) ?>
            </div>
        </div>

        <div class="stat">
            <div class="stat-label">Today</div>
            <div class="stat-value">
                <?= (int) ($statistics['today'] ?? 0) ?>
            </div>
        </div>

        <div class="stat">
            <div class="stat-label">Successful</div>
            <div class="stat-value">
                <?= (int) ($statistics['successful'] ?? 0) ?>
            </div>
        </div>

        <div class="stat">
            <div class="stat-label">Failed</div>
            <div class="stat-value">
                <?= (int) ($statistics['failed'] ?? 0) ?>
            </div>
        </div>
    </div>

    <section class="panel">

        <form method="GET" action="/admin/login-logs" class="filters">

            <input
                type="text"
                name="search"
                placeholder="Search email or Worker ID"
                value="<?= logEscape($searchFilter) ?>"
            >

            <select name="role">
                <option value="">All Roles</option>

                <?php foreach ([
                    'administrator' => 'Administrator',
                    'doctor' => 'Doctor',
                    'nurse' => 'Nurse',
                    'midwife' => 'Midwife',
                    'bhw' => 'BHW',
                    'mother' => 'Mother'
                ] as $value => $label): ?>

                    <option
                        value="<?= logEscape($value) ?>"
                        <?= $roleFilter === $value ? 'selected' : '' ?>
                    >
                        <?= logEscape($label) ?>
                    </option>

                <?php endforeach; ?>
            </select>

            <select name="status">
                <option value="">All Statuses</option>
                <option value="success"
                    <?= $statusFilter === 'success' ? 'selected' : '' ?>>
                    Successful
                </option>
                <option value="failed"
                    <?= $statusFilter === 'failed' ? 'selected' : '' ?>>
                    Failed
                </option>
            </select>

            <button type="submit">Filter Logs</button>

        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Platform</th>
                        <th>Status</th>
                        <th>IP Address</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="7" class="empty">
                            No login activity found.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($logs as $log): ?>

                        <tr>
                            <td>
                                <?= (int) $log['log_id'] ?>
                            </td>

                            <td>
                                <?= logEscape(
                                    $log['user_identifier'] ?? ''
                                ) ?>
                            </td>

                            <td>
                                <?= logEscape(
                                    ucfirst($log['user_role'] ?? 'Unknown')
                                ) ?>
                            </td>

                            <td>
                                <?= logEscape(
                                    ucfirst($log['platform'] ?? '')
                                ) ?>
                            </td>

                            <td>
                                <?php
                                    $isSuccess =
                                        ($log['login_status'] ?? '') === 'success';
                                ?>

                                <span class="status <?= $isSuccess ? 'success' : 'failed' ?>">
                                    <?= $isSuccess ? 'Successful' : 'Failed' ?>
                                </span>
                            </td>

                            <td>
                                <?= logEscape(
                                    $log['ip_address'] ?? ''
                                ) ?>
                            </td>

                            <td>
                                <?= logEscape(
                                    $log['created_at'] ?? ''
                                ) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </section>

</main>

</body>
</html>