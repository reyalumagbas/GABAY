
<?php

$apkFile = __DIR__ . '/../../../downloads/gabay-app.apk';
$apkAvailable = is_file($apkFile);
$apkUrl = '/downloads/gabay-app.apk';
$downloadUrl = 'https://gabaypostnatalcare.site/download';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FFF0F6">
    <title>Download GABAY Mobile App</title>
   <link rel="stylesheet" href="/public/css/download.css?v=3">
</head>
<body>
    <main class="download-page">
        <section class="download-card">
            <div class="app-icon">
                <span>G</span>
            </div>

            <div class="app-label">GABAY POSTNATAL CARE & MCP</div>

            <h1>GABAY Mobile App</h1>

            <p class="description">
                Your companion for postnatal care,
                maternal health services, appointments,
                and your baby's health records.
            </p>

            <div class="qr-section">
                <h2>Scan to Download GABAY</h2>

                <p class="qr-description">
                    Scan this QR code using your Android phone
                    to access the official GABAY app download page.
                </p>

                <div class="qr-container">
                    <div id="gabay-qr-code"></div>
                </div>

                <p class="qr-label">
                    Permanent GABAY App QR Code
                </p>

                <a
                    href="<?= htmlspecialchars($downloadUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="qr-link"
                >
                    gabaypostnatalcare.site/download
                </a>

                <div class="qr-actions">
                    <button
                        type="button"
                        class="qr-action-button"
                        id="download-qr-button"
                    >
                        Save QR Code
                    </button>

                    <button
                        type="button"
                        class="qr-action-button qr-print-button"
                        onclick="window.print()"
                    >
                        Print QR Code
                    </button>
                </div>
            </div>

            <div class="feature-list">
                <div class="feature">
                    <span class="feature-icon">✓</span>
                    <span>Track your MCP services</span>
                </div>

                <div class="feature">
                    <span class="feature-icon">✓</span>
                    <span>View your baby's immunization records</span>
                </div>

                <div class="feature">
                    <span class="feature-icon">✓</span>
                    <span>Manage your consultation schedules</span>
                </div>

                <div class="feature">
                    <span class="feature-icon">✓</span>
                    <span>Access your maternal health records</span>
                </div>
            </div>

            <?php if ($apkAvailable): ?>
                <a
                    href="<?= htmlspecialchars($apkUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="download-button"
                    download="gabay-app.apk"
                >
                    Download for Android
                </a>

                <p class="availability">
                    Android APK available for download
                </p>
            <?php else: ?>
                <div class="download-unavailable">
                    App download coming soon
                </div>

                <p class="availability">
                    The Android installer has not been uploaded yet.
                </p>
            <?php endif; ?>

            <div class="instructions">
                <h2>How to install GABAY</h2>

                <ol>
                    <li>Scan the GABAY QR code using your Android phone.</li>
                    <li>Open the official GABAY download page.</li>
                    <li>Tap Download for Android.</li>
                    <li>Wait for the APK file to finish downloading.</li>
                    <li>Open the downloaded APK on your Android phone.</li>
                    <li>Allow installation from your browser if prompted.</li>
                    <li>Open GABAY and log in using your registered account.</li>
                </ol>
            </div>

            <p class="android-note">
                Currently available for Android devices only.
                Install only from the official GABAY website.
            </p>

            <footer>
                GABAY Postnatal Care & MCP
                <span>Bacolod City Health District · Region VI</span>
            </footer>
        </section>
    </main>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const qrContainer = document.getElementById('gabay-qr-code');
            const saveButton = document.getElementById('download-qr-button');

            if (!qrContainer) {
                return;
            }

            if (typeof QRCode === 'undefined') {
                qrContainer.textContent = 'QR code could not be loaded.';
                if (saveButton) {
                    saveButton.disabled = true;
                }
                return;
            }

            const downloadUrl = <?= json_encode(
                $downloadUrl,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            ) ?>;

            new QRCode(qrContainer, {
                text: downloadUrl,
                width: 220,
                height: 220,
                colorDark: '#263E5C',
                colorLight: '#FFFFFF',
                correctLevel: QRCode.CorrectLevel.H
            });

            if (saveButton) {
                saveButton.addEventListener('click', function () {
                    const canvas = qrContainer.querySelector('canvas');
                    const qrImage = qrContainer.querySelector('img');

                    let imageUrl = '';

                    if (canvas) {
                        imageUrl = canvas.toDataURL('image/png');
                    } else if (qrImage) {
                        imageUrl = qrImage.src;
                    }

                    if (!imageUrl) {
                        alert('QR code is not ready yet.');
                        return;
                    }

                    const link = document.createElement('a');
                    link.href = imageUrl;
                    link.download = 'GABAY-Permanent-QR-Code.png';

                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                });
            }
        });
    </script>
</body>
</html>
