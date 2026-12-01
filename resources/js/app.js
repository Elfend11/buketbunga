document.addEventListener('DOMContentLoaded', () => {
    const navToggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-main-nav]');
    if (navToggle && nav) {
        navToggle.addEventListener('click', () => {
            const isOpen = nav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', String(isOpen));
        });
    }

    const form = document.querySelector('[data-estimator-form]');
    if (!form) return;

    const output = document.querySelector('[data-estimated-total]');
    const whatsappLink = document.querySelector('[data-whatsapp-link]');
    const whatsappMessage = document.querySelector('[data-whatsapp-message]');
    const retryButton = document.querySelector('[data-estimator-retry]');
    let activeRequestController = null;
    let latestRequest = 0;

    const disableWhatsAppLink = () => {
        if (!whatsappLink) return;
        whatsappLink.href = '#';
        whatsappLink.setAttribute('aria-disabled', 'true');
    };

    const showFailure = (message) => {
        if (output) output.textContent = '—';
        disableWhatsAppLink();
        if (whatsappMessage) whatsappMessage.textContent = message;
        if (retryButton) retryButton.hidden = false;
    };

    if (whatsappLink) {
        whatsappLink.addEventListener('click', (event) => {
            if (whatsappLink.getAttribute('aria-disabled') === 'true') {
                event.preventDefault();
            }
        });
    }

    const submit = async () => {
        const requestId = ++latestRequest;
        if (activeRequestController) activeRequestController.abort();
        const requestController = new AbortController();
        activeRequestController = requestController;

        if (whatsappLink) {
            whatsappLink.setAttribute('aria-busy', 'true');
        }
        disableWhatsAppLink();
        if (output) output.textContent = '—';
        if (whatsappMessage) whatsappMessage.textContent = 'Menghitung estimasi...';
        if (retryButton) retryButton.hidden = true;

        const formData = new FormData(form);
        const optionValueIds = [];
        for (const [name, value] of formData.entries()) {
            if (name.startsWith('option_value_ids') && Number(value)) {
                optionValueIds.push(Number(value));
            }
        }
        const data = {
            option_value_ids: optionValueIds,
            add_on_ids: formData.getAll('add_on_ids').map(Number),
            note: formData.get('note') || null,
        };

        let response;
        try {
            response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify(data),
                signal: requestController.signal,
            });
            const result = await response.json().catch(() => null);

            if (requestId !== latestRequest) return;

            if (response.status === 422) {
                const errors = result
                    && typeof result === 'object'
                    && result.errors
                    && typeof result.errors === 'object'
                    ? Object.values(result.errors).flatMap((messages) => Array.isArray(messages) ? messages : [messages])
                    : [];
                const messages = errors.filter((message) => typeof message === 'string');
                showFailure(messages.join(' ') || 'Periksa pilihan personalisasi dan add-on, lalu coba lagi.');
                return;
            }

            if (!response.ok) {
                showFailure('Estimasi tidak dapat dihitung saat ini. Silakan coba lagi.');
                return;
            }

            if (
                !result
                || typeof result !== 'object'
                || !Number.isFinite(result.estimated_total)
                || !Object.prototype.hasOwnProperty.call(result, 'whatsapp_url')
                || (result.whatsapp_url !== null && typeof result.whatsapp_url !== 'string')
                || (typeof result.whatsapp_url === 'string' && result.whatsapp_url.trim() === '')
            ) {
                showFailure('Respons estimasi tidak valid. Silakan coba lagi.');
                return;
            }

            if (output) {
                output.textContent = new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    maximumFractionDigits: 0,
                }).format(result.estimated_total);
            }

            if (result.whatsapp_url) {
                if (whatsappLink) {
                    whatsappLink.href = result.whatsapp_url;
                    whatsappLink.removeAttribute('aria-disabled');
                }
                if (whatsappMessage) whatsappMessage.textContent = '';
            } else {
                disableWhatsAppLink();
                if (whatsappMessage) whatsappMessage.textContent = 'Nomor WhatsApp bisnis belum dikonfigurasi.';
            }
        } catch (error) {
            if (requestId !== latestRequest || (error && error.name === 'AbortError')) return;
            showFailure('Estimasi sementara tidak dapat dihitung. Periksa koneksi lalu coba lagi.');
        } finally {
            if (requestId === latestRequest) {
                if (whatsappLink) whatsappLink.removeAttribute('aria-busy');
                activeRequestController = null;
            }
        }
    };

    if (retryButton) {
        retryButton.addEventListener('click', () => {
            void submit();
        });
    }
    form.addEventListener('change', () => {
        void submit();
    });
    let inputTimer;
    form.addEventListener('input', () => {
        window.clearTimeout(inputTimer);
        inputTimer = window.setTimeout(() => {
            void submit();
        }, 180);
    });
});
