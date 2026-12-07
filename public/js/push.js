// Registers the service worker on every page (needed to install the app and to get notifications).
// On the Notifications page, it also turns push on/off for this device.
(function () {
    const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    }

    const box = document.getElementById('push-box');
    if (!box) return;

    const statusEl = document.getElementById('push-status');
    const onBtn = document.getElementById('push-on');
    const offBtn = document.getElementById('push-off');
    const vapidKey = box.dataset.vapid;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    function show(text, on) {
        statusEl.textContent = text;
        onBtn.hidden = on !== false;
        offBtn.hidden = on !== true;
    }

    function keyToBytes(base64) {
        const padding = '='.repeat((4 - (base64.length % 4)) % 4);
        const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
    }

    async function post(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(body),
        });
        if (!res.ok) throw new Error('Server said ' + res.status);
    }

    async function refresh() {
        if (!supported) {
            const ios = /iphone|ipad/i.test(navigator.userAgent);
            show(ios
                ? 'On iPhone: first add this app to your Home Screen (Share → Add to Home Screen), then open it from there.'
                : 'This browser does not support notifications.', null);
            return;
        }
        if (!window.isSecureContext) {
            show('Notifications need https (or 127.0.0.1 on this computer).', null);
            return;
        }
        if (!vapidKey) {
            show('The server has no VAPID keys yet. Run: php artisan webpush:vapid', null);
            return;
        }
        if (Notification.permission === 'denied') {
            show('Notifications are blocked for this site. Allow them in the browser settings.', null);
            return;
        }
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.getSubscription();
        show(sub ? 'On for this device.' : 'Off for this device.', Boolean(sub));
    }

    onBtn.addEventListener('click', async () => {
        try {
            onBtn.disabled = true;
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') return refresh();

            const reg = await navigator.serviceWorker.ready;
            const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyToBytes(vapidKey) });
            const json = sub.toJSON();
            const encoding = (PushManager.supportedContentEncodings || ['aesgcm'])[0];
            await post(box.dataset.subscribeUrl, { endpoint: json.endpoint, keys: json.keys, contentEncoding: encoding });
            location.reload();
        } catch (e) {
            show('Could not turn on: ' + e.message, false);
        } finally {
            onBtn.disabled = false;
        }
    });

    offBtn.addEventListener('click', async () => {
        try {
            offBtn.disabled = true;
            const reg = await navigator.serviceWorker.ready;
            const sub = await reg.pushManager.getSubscription();
            if (sub) {
                await post(box.dataset.unsubscribeUrl, { endpoint: sub.endpoint });
                await sub.unsubscribe();
            }
            location.reload();
        } catch (e) {
            show('Could not turn off: ' + e.message, true);
        } finally {
            offBtn.disabled = false;
        }
    });

    refresh();
})();
