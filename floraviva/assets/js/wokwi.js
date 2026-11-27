const detail = document.querySelector('[data-wokwi-plant]');

for (const relay of document.querySelectorAll('[data-monitor-plant]')) {
    const panel = detail?.dataset.wokwiPlant === relay.dataset.monitorPlant ? detail : null;
    const status = panel?.querySelector('[role="status"]');
    const summaryStatus = panel ? document.querySelector('[data-detail-monitor-status]') : null;
    let lastReceived = 0;
    function setStatus(message) {
        if (status) status.textContent = message;
        if (summaryStatus) summaryStatus.textContent = message;
    }
    const button = panel?.querySelector('[data-wokwi-connect]') || {};
    const copyButton = panel?.querySelector('[data-wokwi-copy]');
    const sketchLink = panel?.querySelector('[data-wokwi-sketch]');
    copyButton?.addEventListener('click', async () => {
        const original = 'Copiar código';
        copyButton.disabled = true;
        try {
            const response = await fetch(sketchLink.href, { cache: 'no-store' });
            if (!response.ok || response.redirected) throw new Error('Sketch indisponível.');
            const sketch = await response.text();
            if (!sketch.includes('const char* DEMO_CHANNEL = "')) throw new Error('Sketch inválido.');
            await navigator.clipboard.writeText(sketch);
            copyButton.textContent = 'Código copiado!';
        } catch {
            copyButton.textContent = 'Use Baixar sketch';
        } finally {
            setTimeout(() => {
                copyButton.disabled = false;
                copyButton.textContent = original;
            }, 2500);
        }
    });
    let client;
    const refreshLink = panel?.querySelector('[data-refresh-readings]');
    let saving = false;
    let pendingReading = null;
    async function refreshReadings() {
        const response = await fetch(refreshLink?.href || location.href, { cache: 'no-store' });
        if (!response.ok) throw new Error('Falha ao atualizar leituras.');

        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const card = '[data-plant-card="' + relay.dataset.monitorPlant + '"]';
        const selectors = [
            card + ' .status-tag',
            card + ' .plant-quote',
            card + ' .metrics',
            ...(panel ? ['[data-reading-history]', '[data-watering-history]', '[data-detail-metrics]', '[data-detail-message]'] : []),
        ];

        const updates = selectors.map(selector => [
            document.querySelector(selector),
            page.querySelector(selector),
        ]);
        if (updates.some(([current, updated]) => !current || !updated)) {
            throw new Error('Leituras indisponíveis na página.');
        }
        updates.forEach(([current, updated]) => current.replaceWith(updated));
    }

    function applyReading(reading) {
        const metrics = relay.querySelectorAll('.metrics strong');
        metrics[0].textContent = reading.umidade + '%';
        metrics[1].textContent = reading.luz + '%';
        metrics[2].textContent = reading.temperatura + '°C';
        relay.querySelector('.plant-quote').textContent = '"' + reading.mensagem + '"';
        const tag = relay.querySelector('.status-tag');
        tag.classList.remove('status-pending', 'status-water', 'status-active');
        tag.classList.add(reading.regar ? 'status-water' : 'status-active');
        tag.textContent = reading.regar ? 'Precisa de água' : 'Monitorada';
        if (panel) {
            const current = document.querySelectorAll('[data-detail-metrics] strong');
            const values = [reading.umidade + '%', reading.luz + '%', reading.temperatura + '°C'];
            current.forEach((element, index) => {
                element.textContent = values[index];
            });
            const message = document.querySelector('[data-detail-message]');
            if (message) message.textContent = reading.mensagem.replace(/^Wokwi(?: demo)? \(solo e luz simulados, (?:movimento detectado|sem movimento)\)\.\s*/, '');
        }
    }

    let historyBusy = false;
    let historyPending = false;
    async function refreshHistory() {
        if (!panel) return;
        if (historyBusy) {
            historyPending = true;
            return;
        }

        historyBusy = true;
        try {
            const response = await fetch(refreshLink.href, { cache: 'no-store' });
            if (!response.ok) throw new Error('Histórico indisponível.');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            for (const selector of ['[data-reading-history]', '[data-watering-history]']) {
                const updated = page.querySelector(selector);
                if (updated) document.querySelector(selector)?.replaceWith(updated);
            }
        } catch {
            // A próxima leitura tenta atualizar o histórico novamente.
        } finally {
            historyBusy = false;
            if (historyPending) {
                historyPending = false;
                refreshHistory();
            }
        }
    }

    const wateringForm = panel ? document.querySelector('[data-watering-form]') : null;
    wateringForm?.addEventListener('submit', async event => {
        event.preventDefault();
        const submit = wateringForm.querySelector('button');
        const feedback = document.querySelector('[data-watering-status]');
        if (submit.disabled) return;
        submit.disabled = true;
        try {
            const response = await fetch(wateringForm.action, { method: 'POST', body: new FormData(wateringForm) });
            if (!response.ok) throw new Error('Falha ao registrar rega.');
            feedback.textContent = 'Rega manual registrada.';
            await refreshHistory();
        } catch {
            feedback.textContent = 'Não foi possível registrar a rega. Tente novamente.';
        } finally {
            submit.disabled = false;
        }
    });

    refreshLink?.addEventListener('click', async event => {
        event.preventDefault();
        if (saving) return;
        try {
            await refreshReadings();
            setStatus('Leituras atualizadas.');
        } catch {
            setStatus('Não foi possível atualizar as leituras. Tente novamente.');
        }
    });

    function toggleConnection() {
        if (client) {
            client.end(true);
            client = null;
            pendingReading = null;
            button.textContent = 'Retomar monitoramento';

            setStatus('Monitoramento pausado nesta página.');
            return;
        }

        if (!window.mqtt) {
            setStatus('Não foi possível carregar a conexão MQTT. Recarregue a página.');
            return;
        }

        const topic = relay.dataset.wokwiTopic;
        const demoTopic = relay.dataset.wokwiDemo;
        const topics = [topic, demoTopic];
        const active = window.mqtt.connect('wss://broker.emqx.io:8084/mqtt', {
            connectTimeout: 8000,
            reconnectPeriod: 2000,
            keepalive: 20,
        });
        client = active;
        lastReceived = Date.now();

        button.textContent = 'Pausar monitoramento';
        setStatus('Conectando ao servidor MQTT…');

        active.on('connect', () => {
            active.subscribe(topics, error => {
                if (client !== active) return;
                setStatus(error ? 'Falha ao inscrever o canal.' : 'Aguardando o Wokwi enviar uma leitura…');
            });
        });
        active.on('offline', () => {
            if (client === active) setStatus('Conexão interrompida. Tentando reconectar…');
        });
        active.on('error', () => {
            if (client === active) setStatus('Servidor MQTT indisponível. Tentando novamente…');
        });
        async function receiveReading(receivedTopic, bytes, packet) {
            if (client !== active || packet.retain || !topics.includes(receivedTopic) || bytes.length > 512) return;
            if (saving) {
                pendingReading = [receivedTopic, bytes, packet];
                return;
            }
            const text = bytes.toString();
            const signature = text.slice(0, 64);
            const isDemo = receivedTopic === demoTopic;
            const headers = { 'Content-Type': 'application/json' };
            let body;
            if (isDemo) {
                try {
                    const data = JSON.parse(text);
                    if (data.planta_id !== 0) return;
                    body = JSON.stringify({ ...data, planta_id: Number(relay.dataset.monitorPlant) });
                } catch {
                    return;
                }
                headers['X-Wokwi-Demo'] = '1';
                headers['X-Wokwi-Csrf'] = relay.dataset.wokwiCsrf;
            } else {
                if (!/^[a-f0-9]{64}\n/.test(text)) return;
                headers['X-Wokwi-Signature'] = signature;
                body = text.slice(65);
            }

            saving = true;
            try {
                const response = await fetch('api/leitura.php', {
                    method: 'POST',
                    headers,
                    body,
                });
                if (!response.ok) {
                    if (client === active) setStatus('O FloraViva recusou a leitura (' + response.status + ').');
                    return;
                }
                const reading = await response.json();
                if (client === active) {
                    lastReceived = Date.now();
                    applyReading(reading);
                    document.dispatchEvent(new Event('floraviva:reading'));
                    setStatus('Leitura salva às ' + new Date().toLocaleTimeString('pt-BR') + '.');
                    refreshHistory();
                }
            } catch {
                if (client === active) setStatus('Não foi possível acessar o PHP no XAMPP.');
            } finally {
                saving = false;
                const next = pendingReading;
                pendingReading = null;
                if (next && client === active) receiveReading(...next);
            }
        }
        active.on('message', receiveReading);
    }

    panel?.querySelector('[data-wokwi-connect]').addEventListener('click', toggleConnection);
    toggleConnection();
    if (panel) {
        setInterval(() => {
            if (client?.connected && Date.now() - lastReceived > 15000) {
                setStatus('Sem novas leituras. Confira se o Wokwi está rodando com o sketch da planta.');
            }
        }, 5000);
    }
}