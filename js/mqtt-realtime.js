(() => {
    let noticeTimer;

    function showNotice(message) {
        let notice = document.getElementById('mqttRealtimeNotice');
        if (!notice) {
            notice = document.createElement('div');
            notice.id = 'mqttRealtimeNotice';
            notice.setAttribute('role', 'status');
            notice.setAttribute('aria-live', 'polite');
            notice.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:10000;max-width:min(420px,calc(100vw - 40px));padding:14px 18px;border-radius:10px;background:#10243b;color:#fff;box-shadow:0 8px 24px rgba(0,0,0,.24);font:500 14px/1.45 system-ui,sans-serif;opacity:0;transform:translateY(8px);transition:opacity .2s,transform .2s;pointer-events:none';
            document.body.appendChild(notice);
        }
        notice.textContent = message;
        notice.style.opacity = '1';
        notice.style.transform = 'translateY(0)';
        window.clearTimeout(noticeTimer);
        noticeTimer = window.setTimeout(() => {
            notice.style.opacity = '0';
            notice.style.transform = 'translateY(8px)';
        }, 5000);
    }

    const state = window.CampusRealtime = { connected: false, notify: showNotice };

    async function connect() {
        try {
            const response = await fetch('auth/mqtt_client_config.php', { cache: 'no-store' });
            const config = await response.json();
            if (!response.ok || !config.success) throw new Error(config.message || 'Could not load MQTT settings.');
            if (!config.enabled) {
                console.warn('Mosquitto MQTT is not configured; reservation pages are using refresh fallback.');
                return;
            }
            if (!window.mqtt || typeof window.mqtt.connect !== 'function') {
                throw new Error('The MQTT browser client did not load.');
            }

            const client = window.mqtt.connect(config.url, {
                clientId: `campus_${Math.random().toString(16).slice(2, 12)}`,
                clean: true,
                connectTimeout: 10000,
                reconnectPeriod: 3000
            });

            client.on('connect', () => {
                client.subscribe(config.topic, { qos: 1 }, error => {
                    if (error) {
                        state.connected = false;
                        console.error('Could not subscribe to Mosquitto updates:', error);
                        return;
                    }
                    state.connected = true;
                    document.dispatchEvent(new CustomEvent('campus:realtime-connected'));
                });
            });

            client.on('close', () => { state.connected = false; });
            client.on('offline', () => { state.connected = false; });
            client.on('error', error => {
                state.connected = false;
                console.error('Mosquitto connection error:', error);
            });
            client.on('message', (topic, message) => {
                if (topic !== config.topic) return;
                let update;
                try {
                    const text = typeof message === 'string'
                        ? message
                        : new TextDecoder().decode(message);
                    update = JSON.parse(text);
                } catch (error) {
                    console.error('Ignoring an invalid Mosquitto update message:', error);
                    return;
                }
                if (update.type !== 'campus.changed') return;
                document.dispatchEvent(new CustomEvent('campus:realtime-update', { detail: update }));
                showNotice('A campus reservation update arrived. This page is refreshing.');
            });
        } catch (error) {
            state.connected = false;
            console.error('Real-time reservation updates are unavailable:', error);
        }
    }

    connect();
})();
