const TOKEN_KEY = 'bodhini_scanner_token';
const QUEUE_KEY = 'bodhini_scanner_offline_queue';
const PICKUP_KEY = 'bodhini_scanner_pickup_token';

const apiBase = '/api/scanner/v1';

function uuid() {
    if (crypto.randomUUID) {
        return crypto.randomUUID();
    }

    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;
        const v = c === 'x' ? r : (r & 0x3) | 0x8;

        return v.toString(16);
    });
}

function loadQueue() {
    try {
        return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
    } catch {
        return [];
    }
}

function saveQueue(queue) {
    localStorage.setItem(QUEUE_KEY, JSON.stringify(queue));
}

async function postScan(token, payload) {
    const response = await fetch(`${apiBase}/scans`, {
        method: 'POST',
        headers: {
            Authorization: `Bearer ${token}`,
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    });

    const body = await response.json().catch(() => ({}));

    return { ok: response.ok, status: response.status, body };
}

async function syncQueue(token) {
    const queue = loadQueue();

    if (queue.length === 0) {
        return { synced: 0 };
    }

    const response = await fetch(`${apiBase}/sync`, {
        method: 'POST',
        headers: {
            Authorization: `Bearer ${token}`,
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ scans: queue }),
    });

    if (!response.ok) {
        throw new Error('Sync failed');
    }

    saveQueue([]);
    const body = await response.json();

    return { synced: body.event_count ?? queue.length };
}

function extractCredentialToken(raw) {
  const value = raw.trim();

  if (!value) {
    return null;
  }

  try {
    const url = new URL(value);
    const parts = url.pathname.split('/').filter(Boolean);
    const leaf = parts[parts.length - 1];

    return leaf || null;
  } catch {
    return value;
  }
}

function alertSummary(data) {
    const alerts = data.alerts || {};
    const lines = [];

    if (alerts.has_allergy_alert) {
        lines.push('Allergy alert');
    }

    if (alerts.has_medical_alert) {
        lines.push('Medical alert');
    }

    if (alerts.pickup_warning) {
        lines.push('Pickup not verified');
    }

    return lines;
}

function mountScannerApp(root) {
    const tokenInput = root.querySelector('[data-token-input]');
    const saveToken = root.querySelector('[data-save-token]');
    const scannerPanel = root.querySelector('[data-scanner-panel]');
    const setupPanel = root.querySelector('[data-setup-panel]');
    const video = root.querySelector('[data-video]');
    const resultEl = root.querySelector('[data-result]');
    const queueCount = root.querySelector('[data-queue-count]');
    const syncBtn = root.querySelector('[data-sync]');
    const pickupBanner = root.querySelector('[data-pickup-banner]');
    const clearPickup = root.querySelector('[data-clear-pickup]');
    const manualInput = root.querySelector('[data-manual-token]');
    const manualSubmit = root.querySelector('[data-manual-submit]');

    let deviceToken = localStorage.getItem(TOKEN_KEY) || '';
    let pickupToken = sessionStorage.getItem(PICKUP_KEY) || '';
    let stream = null;
    let scanning = false;

    function refreshUi() {
        const hasToken = deviceToken !== '';
        setupPanel.classList.toggle('hidden', hasToken);
        scannerPanel.classList.toggle('hidden', !hasToken);
        queueCount.textContent = String(loadQueue().length);

        if (pickupToken) {
            pickupBanner.classList.remove('hidden');
            pickupBanner.textContent = 'Pickup card ready for next checkout.';
        } else {
            pickupBanner.classList.add('hidden');
        }
    }

    async function applyScan(credentialToken, isPickup = false) {
        if (!credentialToken) {
            return;
        }

        if (isPickup) {
            pickupToken = credentialToken;
            sessionStorage.setItem(PICKUP_KEY, pickupToken);
            resultEl.classList.remove('hidden');
            resultEl.className = 'success-banner';
            resultEl.textContent = 'Pickup person captured. Scan the child to check out.';
            refreshUi();

            return;
        }

        const payload = {
            credential_token: credentialToken,
            client_event_id: uuid(),
            recorded_at: new Date().toISOString(),
        };

        if (pickupToken) {
            payload.pickup_credential_token = pickupToken;
        }

        if (!navigator.onLine) {
            const queue = loadQueue();
            queue.push(payload);
            saveQueue(queue);
            resultEl.classList.remove('hidden');
            resultEl.className = 'alert-banner';
            resultEl.textContent = 'Offline — scan queued.';
            pickupToken = '';
            sessionStorage.removeItem(PICKUP_KEY);
            refreshUi();

            return;
        }

        const result = await postScan(deviceToken, payload);

        if (!result.ok) {
            resultEl.classList.remove('hidden');
            resultEl.className = 'error-banner';
            resultEl.textContent = result.body.message || 'Scan rejected.';

            return;
        }

        const data = result.body;
        const alerts = alertSummary(data);
        const name = data.display_name || 'Recorded';

        resultEl.classList.remove('hidden');
        resultEl.className = alerts.length > 0 ? 'alert-banner' : 'success-banner';
        resultEl.textContent = alerts.length > 0
            ? `${name} — ${data.event_type || 'recorded'}. ${alerts.join('. ')}.`
            : `${name} — ${data.event_type || 'recorded'}.`;

        if (pickupToken && data.event_type === 'check_out') {
            pickupToken = '';
            sessionStorage.removeItem(PICKUP_KEY);
        }

        refreshUi();
    }

    async function startCamera() {
        if (!window.isSecureContext || !navigator.mediaDevices) {
            return;
        }

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            video.srcObject = stream;
            await video.play();
            scanLoop();
        } catch {
            resultEl.className = 'alert-banner';
            resultEl.textContent = 'Camera unavailable — use manual token entry below.';
        }
    }

    function stopCamera() {
        scanning = false;

        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }
    }

    async function scanLoop() {
        if (!('BarcodeDetector' in window) || scanning) {
            return;
        }

        scanning = true;
        const detector = new BarcodeDetector({ formats: ['qr_code'] });
        let last = '';

        while (scanning && stream) {
            try {
                const codes = await detector.detect(video);

                if (codes[0]?.rawValue && codes[0].rawValue !== last) {
                    last = codes[0].rawValue;
                    const token = extractCredentialToken(codes[0].rawValue);

                    if (token) {
                        await applyScan(token, false);
                        await new Promise((r) => setTimeout(r, 1500));
                    }
                }
            } catch {
                // ignore frame errors
            }

            await new Promise((r) => requestAnimationFrame(r));
        }
    }

    saveToken?.addEventListener('click', () => {
        deviceToken = (tokenInput?.value || '').trim();
        localStorage.setItem(TOKEN_KEY, deviceToken);
        refreshUi();
        startCamera();
    });

    syncBtn?.addEventListener('click', async () => {
        try {
            const { synced } = await syncQueue(deviceToken);
            resultEl.className = 'success-banner';
            resultEl.textContent = `Synced ${synced} queued scan(s).`;
            refreshUi();
        } catch {
            resultEl.className = 'error-banner';
            resultEl.textContent = 'Could not sync — check connection.';
        }
    });

    clearPickup?.addEventListener('click', () => {
        pickupToken = '';
        sessionStorage.removeItem(PICKUP_KEY);
        refreshUi();
    });

    manualSubmit?.addEventListener('click', async () => {
        const token = extractCredentialToken(manualInput?.value || '');
        const pickupMode = root.dataset.awaitingPickup === '1';

        if (token) {
            await applyScan(token, pickupMode);
            manualInput.value = '';
            delete root.dataset.awaitingPickup;
        }
    });

    root.querySelector('[data-pickup-mode]')?.addEventListener('click', () => {
        resultEl.className = 'alert-banner';
        resultEl.textContent = 'Scan the pickup person\'s QR next.';
        root.dataset.awaitingPickup = '1';
    });

    root.addEventListener('manual-pickup', async (event) => {
        const token = extractCredentialToken(event.detail || '');

        if (token) {
            await applyScan(token, true);
        }
    });

    window.addEventListener('online', () => {
        if (deviceToken && loadQueue().length > 0) {
            syncQueue(deviceToken).then(() => refreshUi()).catch(() => {});
        }
    });

    refreshUi();

    if (deviceToken) {
        startCamera();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-scanner-app]');

    if (root) {
        mountScannerApp(root);
    }

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/scanner-sw.js', { scope: '/scanner/' }).catch(() => {});
    }
});