document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-estimator-form]');
    if (!form) return;

    const output = document.querySelector('[data-estimated-total]');
    const whatsappLink = document.querySelector('[data-whatsapp-link]');
    const whatsappMessage = document.querySelector('[data-whatsapp-message]');
    const submit = async () => {
        const formData = new FormData(form);
        const data = {
            option_value_ids: formData.getAll('option_value_ids').map(Number),
            add_on_ids: formData.getAll('add_on_ids').map(Number),
            note: formData.get('note') || null,
        };

        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify(data),
        });

        if (!response.ok) {
            if (response.status === 422 && whatsappLink) {
                whatsappLink.href = '#';
                whatsappLink.setAttribute('aria-disabled', 'true');
                if (whatsappMessage) {
                    const errorResult = await response.json();
                    const messages = errorResult.errors ? Object.values(errorResult.errors).flat() : [];
                    whatsappMessage.textContent = messages.join(' ') || 'Periksa pilihan personalisasi dan add-on.';
                }
            }
            return;
        }
        const result = await response.json();
        if (output) {
            output.textContent = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0,
            }).format(result.estimated_total);
        }
        if (whatsappLink) {
            if (result.whatsapp_url) {
                whatsappLink.href = result.whatsapp_url;
                whatsappLink.removeAttribute('aria-disabled');
                if (whatsappMessage) whatsappMessage.textContent = '';
            } else {
                whatsappLink.href = '#';
                whatsappLink.setAttribute('aria-disabled', 'true');
                if (whatsappMessage) whatsappMessage.textContent = 'Nomor WhatsApp bisnis belum dikonfigurasi.';
            }
        }
    };

    form.addEventListener('change', submit);
    form.addEventListener('input', submit);
});
