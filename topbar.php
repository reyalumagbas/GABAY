<?php
if (!isset($page_title)) $page_title = 'Dashboard';
if (!isset($page_subtitle)) $page_subtitle = '';
?>
<header class="topbar">
    <div class="topbar-heading">
        <h1><?= htmlspecialchars($page_title) ?></h1>
        <?php if ($page_subtitle): ?>
            <p><?= htmlspecialchars($page_subtitle) ?></p>
        <?php endif; ?>
    </div>

    <div class="topbar-actions">
        

        <div class="user-chip">
            <div class="user-avatar" style="display:flex;align-items:center;justify-content:center;background:#dbeafe;color:#1d4ed8;font-weight:700;">
                <?= htmlspecialchars(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?>
            </div>
            <div class="user-meta">
                <span class="user-name"><?= htmlspecialchars($user['name'] ?? 'User') ?></span>
                <span class="user-role">
                    <?php
                    $roleLabels = [
                        'administrator' => 'Administrator',
                        'midwife_nurse' => 'Midwife/Nurse',
                        'bhw' => 'Barangay Health Worker (BHW)'
                    ];
                    echo htmlspecialchars($roleLabels[$user['role'] ?? ''] ?? 'Healthcare Worker');
                    ?>
                </span>
            </div>
        </div>
    </div>
</header>