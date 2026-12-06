<script setup>
import { ref, onMounted, onUnmounted, nextTick } from 'vue';

const props = defineProps({
    messages: { type: Array, default: () => [] },
    messagesUrl: { type: String, default: '' },
    lastId: { type: Number, default: 0 },
    pollInterval: { type: Number, default: 4000 },
    conversation: { type: Object, default: () => ({}) },
    csrfToken: { type: String, default: '' },
});

const SENDER = {
    CUSTOMER: 'customer',
    OWNER: 'owner',
    ASSISTANT: 'assistant',
    SYSTEM: 'system',
};

const TYPE = {
    TEXT: 'text',
    IMAGE: 'image',
    LOCATION: 'location',
    PRODUCT_CARD: 'product_card',
    MENU: 'menu',
    ORDER_SUMMARY: 'order_summary',
};

const chatMessages = ref([...props.messages]);
const lastIdRef = ref(props.lastId);
const imagePreview = ref(null);
const sending = ref(false);
const inlineError = ref(null);
let pollTimer = null;

const senderClass = (message) => {
    switch (message.sender_type) {
        case SENDER.CUSTOMER: return 'customer';
        case SENDER.OWNER: return 'owner';
        case SENDER.ASSISTANT: return 'assistant';
        default: return 'system';
    }
};

const senderLabel = (message) => {
    switch (message.sender_type) {
        case SENDER.CUSTOMER: return 'Kamu';
        case SENDER.OWNER: return 'Owner BLOOMÉ';
        case SENDER.ASSISTANT: return 'Asisten BLOOMÉ';
        default: return 'Sistem BLOOMÉ';
    }
};

const messageTime = (message) => {
    if (!message.created_at) return '';
    return new Date(message.created_at).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const formatPrice = (value) => {
    return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
};

const messagesRef = ref(null);

const nearBottom = (threshold = 120) => {
    const el = messagesRef.value;
    if (!el) return false;
    return el.scrollHeight - el.scrollTop - el.clientHeight < threshold;
};

const scrollToBottom = () => {
    const el = messagesRef.value;
    if (el) el.scrollTop = el.scrollHeight;
};

const setError = (message) => {
    inlineError.value = message;
    setTimeout(() => { inlineError.value = null; }, 5000);
};

const poll = async () => {
    if (!props.messagesUrl || sending.value || document.hidden) return;
    sending.value = true;
    try {
        const response = await fetch(`${props.messagesUrl}?after_id=${encodeURIComponent(lastIdRef.value)}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        if (!response.ok) return;
        const payload = await response.json().catch(() => null);
        if (!payload) return;
        if (Array.isArray(payload.messages) && payload.messages.length > 0) {
            appendMessages(payload.messages);
        }
        if (payload.conversation) {
            updateConversationStatus(payload.conversation);
        }
    } catch (error) {
        // Jaringan sementara terputus: polling berikutnya akan mencoba lagi.
    } finally {
        sending.value = false;
    }
};

const startPolling = () => {
    if (pollTimer !== null || document.hidden) return;
    pollTimer = window.setInterval(() => { void poll(); }, props.pollInterval);
};

const stopPolling = () => {
    if (pollTimer === null) return;
    window.clearInterval(pollTimer);
    pollTimer = null;
};

const appendMessages = (newMessages) => {
    const forceScroll = nearBottom();
    for (const message of newMessages) {
        const id = Number(message.id) || 0;
        if (chatMessages.value.some((m) => Number(m.id) === id)) continue;
        chatMessages.value.push(message);
        lastIdRef.value = Math.max(lastIdRef.value, id);
    }
    if (forceScroll) scrollToBottom();
};

const updateConversationStatus = (conversation) => {
    if (!conversation || !conversation.status) return;
    const el = document.querySelector('[data-chat-status]');
    if (el) {
        el.textContent = conversation.status_label || conversation.status;
        el.className = 'status status--' + conversation.status;
    }
};
const handleImageChange = (event) => {
    const file = event.target.files && event.target.files[0];
    if (!file || !file.type.startsWith('image/')) return;
    if (imagePreview.value?.previewUrl) {
        URL.revokeObjectURL(imagePreview.value.previewUrl);
    }
    const size = file.size >= 1024 * 1024
        ? (file.size / (1024 * 1024)).toFixed(1) + ' MB'
        : Math.max(1, Math.round(file.size / 1024)) + ' KB';
    imagePreview.value = {
        file,
        previewUrl: URL.createObjectURL(file),
        name: file.name,
        size,
    };
};

const clearImage = () => {
    if (imagePreview.value?.previewUrl) {
        URL.revokeObjectURL(imagePreview.value.previewUrl);
    }
    imagePreview.value = null;
    const input = document.querySelector('[data-image-input]');
    if (input) input.value = '';
};

const submitForm = async (form, event) => {
    if (event) event.preventDefault();
    const submitButton = form.querySelector('button[type="submit"]');
    const previousLabel = submitButton ? submitButton.textContent : '';
    inlineError.value = null;

    if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = 'Mengirim...';
    }
    sending.value = true;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': props.csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new FormData(form),
        });
        const payload = await response.json().catch(() => null);

        if (response.status === 422) {
            const errors = payload && payload.errors && typeof payload.errors === 'object'
                ? Object.values(payload.errors).flatMap((value) => Array.isArray(value) ? value : [value])
                : [];
            setError(errors.filter((m) => typeof m === 'string').join(' ') || 'Periksa kembali isian lalu coba lagi.');
            return;
        }

        if (!response.ok || !payload) {
            setError('Pesan belum dapat dikirim. Periksa koneksi lalu coba lagi.');
            return;
        }

        appendMessages(payload.messages || []);
        if (payload.conversation) updateConversationStatus(payload.conversation);

        const textField = form.querySelector('textarea[name="body"], input[name="caption"], textarea[name="caption"]');
        if (textField) textField.value = '';
        const fileField = form.querySelector('input[type="file"]');
        if (fileField) {
            fileField.value = '';
            clearImage();
        }
        const addressField = form.querySelector('textarea[name="address"]');
        if (addressField) addressField.value = '';
        const mapsField = form.querySelector('input[name="maps_url"]');
        if (mapsField) mapsField.value = '';
        const details = form.closest('details');
        if (details && form.classList.contains('chat-location-form')) details.removeAttribute('open');

        scrollToBottom();
    } catch (error) {
        setError('Pesan belum dapat dikirim. Periksa koneksi lalu coba lagi.');
    } finally {
        sending.value = false;
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = previousLabel;
        }
    }
};

const handleSubmit = (event) => {
    event.stopImmediatePropagation();
    submitForm(event.target.closest('form'), event);
};

const handleMenuChoice = (message, choice) => {
    const key = choice.key || '';
    const action = choice.action || '';
    if (action === 'open_custom_modal') {
        window.location.href = choice.detail_url || '/custom/create';
        return;
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = choice.detail_url || `${props.messagesUrl.replace('/messages', '')}/menu`;
    form.className = 'chat-form chat-ajax';
    const tokenInput = document.createElement('input');
    tokenInput.type = 'hidden';
    tokenInput.name = '_token';
    tokenInput.value = props.csrfToken;
    form.appendChild(tokenInput);
    const keyInput = document.createElement('input');
    keyInput.type = 'hidden';
    keyInput.name = 'choice';
    keyInput.value = key;
    form.appendChild(keyInput);
    document.body.appendChild(form);
    void submitForm(form);
};

const handleVisibilityChange = () => {
    if (document.hidden) {
        stopPolling();
    } else {
        void poll();
        startPolling();
    }
};

onMounted(() => {
    nextTick(scrollToBottom);
    startPolling();
    document.addEventListener('visibilitychange', handleVisibilityChange);
});

onUnmounted(() => {
    stopPolling();
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    if (imagePreview.value?.previewUrl) {
        URL.revokeObjectURL(imagePreview.value.previewUrl);
    }
});
</script>

<template>
    <div class="chat-messages" data-chat-messages role="log" aria-live="polite" aria-relevant="additions" ref="messagesRef">
        <div v-if="inlineError" class="alert alert-error chat-inline-error">{{ inlineError }}</div>

        <article
            v-for="message in chatMessages"
            :key="message.id"
            class="chat-message"
            :class="'chat-message--' + senderClass(message)"
            data-message-id="message.id"
            data-message-type="message.message_type"
        >
            <div class="chat-message-meta">
                <span class="chat-sender">{{ senderLabel(message) }}</span>
                <time :datetime="message.created_at">{{ messageTime(message) }}</time>
            </div>

            <a
                v-if="message.message_type === TYPE.IMAGE && message.attachment_path"
                class="chat-attachment"
                :href="message.attachment_url"
                target="_blank"
                rel="noopener noreferrer"
            >
                <img
                    :src="message.attachment_url"
                    :alt="'Lampiran foto dari ' + senderLabel(message)"
                    loading="lazy"
                >
                <span>Buka foto ukuran penuh</span>
            </a>

            <div v-if="message.body" class="chat-bubble" v-html="message.body"></div>

            <div v-else-if="message.message_type === TYPE.LOCATION" class="chat-location">
                <span class="chat-location-label">{{ message.metadata?.label ?? 'Lokasi Google Maps' }}</span>
                <p v-if="message.metadata?.address">{{ message.metadata.address }}</p>
                <a
                    v-if="message.metadata?.maps_url"
                    class="button button-secondary chat-small-button"
                    :href="message.metadata.maps_url"
                    target="_blank"
                    rel="noopener noreferrer"
                >Buka di Google Maps</a>
            </div>

            <div v-else-if="message.message_type === TYPE.PRODUCT_CARD" class="chat-product-card">
                <img
                    v-if="message.metadata?.image_url"
                    :src="message.metadata.image_url"
                    :alt="message.metadata.name ?? 'Buket BLOOMÉ'"
                    loading="lazy"
                >
                <span v-else class="chat-product-fallback">BLOOMÉ</span>
                <div class="chat-product-body">
                    <span class="chat-product-category">{{ message.metadata?.category ?? 'Buket' }}</span>
                    <strong>{{ message.metadata?.name ?? 'Buket BLOOMÉ' }}</strong>
                    <p v-if="message.metadata?.description">{{ message.metadata.description }}</p>
                    <span class="chat-product-price">
                        Rp {{ formatPrice(message.metadata?.price ?? 0) }}
                    </span>
                    <div class="chat-product-actions">
                        <a
                            v-if="message.metadata?.detail_url"
                            class="button button-secondary chat-small-button"
                            :href="message.metadata.detail_url"
                        >Lihat Detail</a>
                        <form
                            v-else-if="message.metadata?.product_id"
                            method="POST"
                            :action="'/chat/' + props.conversation.id + '/pick_product'"
                            data-chat-ajax
                            @submit="handleSubmit"
                        >
                            <input type="hidden" name="_token" :value="props.csrfToken">
                            <input type="hidden" name="product_id" :value="message.metadata.product_id">
                            <button class="button chat-small-button" type="submit">Pilih Buket</button>
                        </form>
                    </div>
                </div>
            </div>

            <div v-else-if="message.message_type === TYPE.MENU && message.metadata?.choices" class="chat-choices" aria-label="Pilihan menu Asisten BLOOMÉ">
                <button
                    v-for="choice in message.metadata.choices"
                    :key="choice.key"
                    class="button button-secondary chat-small-button"
                    @click="handleMenuChoice(message, choice)"
                >{{ choice.label ?? (choice.key ?? 'Pilih') }}</button>
            </div>

            <div v-else-if="message.message_type === TYPE.ORDER_SUMMARY" class="chat-order-card">
                <div class="chat-order-head">
                    <strong>{{ message.metadata?.order_code ?? 'Ringkasan pesanan' }}</strong>
                    <span class="status" :class="'status--' + (message.metadata?.status ?? 'draft')">
                        {{ message.metadata?.status_label ?? 'Draft pesanan' }}
                    </span>
                </div>
                <ul v-if="message.metadata?.items && Array.isArray(message.metadata.items)" class="chat-order-items">
                    <li v-for="item in message.metadata.items" :key="item.product_name + item.quantity">
                        <span>{{ item.product_name ?? 'Item pesanan' }} × {{ item.quantity ?? 1 }}</span>
                        <strong>Rp {{ formatPrice(item.subtotal ?? 0) }}</strong>
                    </li>
                </ul>
                <div class="chat-order-total">
                    <span>Total</span>
                    <strong>Rp {{ formatPrice(message.metadata?.total_amount ?? 0) }}</strong>
                </div>
            </div>
        </article>
    </div>

    <div class="chat-composer">
        <form class="chat-form" method="POST" :action="props.messagesUrl.replace('/messages', '')" data-chat-ajax @submit="handleSubmit">
            <input type="hidden" name="_token" :value="props.csrfToken">
            <label class="chat-form-field">
                <span>Tulis pesan</span>
                <textarea
                    name="body"
                    rows="2"
                    maxlength="2000"
                    required
                    placeholder="Tulis pertanyaan, detail buket, atau pesan untuk owner..."
                ></textarea>
            </label>
            <div class="chat-form-actions">
                <span class="chat-form-hint">Teks maksimal 2.000 karakter.</span>
                <button class="button" type="submit" :disabled="sending">Kirim Pesan</button>
            </div>
        </form>

        <form
            class="chat-form chat-form--inline"
            method="POST"
            :action="props.messagesUrl.replace('/messages', '') + '/image'"
            enctype="multipart/form-data"
            data-chat-ajax
            @submit="handleSubmit"
        >
            <input type="hidden" name="_token" :value="props.csrfToken">
            <label class="chat-file-field">
                <span>Kirim foto</span>
                <input
                    type="file"
                    name="image"
                    accept="image/jpeg,image/png,image/webp"
                    required
                    data-image-input
                    @change="handleImageChange"
                >
            </label>
            <div class="chat-upload" data-image-preview-wrap :hidden="!imagePreview">
                <img class="chat-image-preview" data-image-preview :src="imagePreview?.previewUrl" :alt="'Pratinjau ' + (imagePreview?.name ?? '')">
                <div class="chat-upload-meta">
                    <span class="chat-upload-name" data-image-name>{{ imagePreview?.name }} · {{ imagePreview?.size }}</span>
                    <button class="chat-upload-remove" type="button" data-image-clear @click="clearImage">Hapus foto</button>
                </div>
            </div>
            <label class="chat-form-field chat-form-field--compact">
                <span>Keterangan foto (opsional)</span>
                <input type="text" name="caption" maxlength="500" placeholder="Contoh: referensi warna wrapping">
            </label>
            <button class="button button-secondary chat-small-button" type="submit" :disabled="sending">Kirim Foto</button>
        </form>

        <details class="chat-location-details">
            <summary class="button button-secondary chat-small-button">Bagikan Lokasi Google Maps</summary>
            <form
                class="chat-form chat-location-form"
                method="POST"
                :action="props.messagesUrl.replace('/messages', '') + '/location'"
                data-chat-ajax
                @submit="handleSubmit"
            >
                <input type="hidden" name="_token" :value="props.csrfToken">
                <fieldset class="chat-radio-group">
                    <legend>Jenis lokasi</legend>
                    <label><input type="radio" name="location_type" value="delivery" checked> Lokasi pengantaran</label>
                    <label><input type="radio" name="location_type" value="store"> Lokasi toko / acara</label>
                </fieldset>
                <label class="chat-form-field">
                    <span>Label lokasi (opsional)</span>
                    <input type="text" name="label" maxlength="120" placeholder="Contoh: Rumah penerima">
                </label>
                <label class="chat-form-field">
                    <span>Alamat lengkap</span>
                    <textarea name="address" rows="2" maxlength="500" placeholder="Nama jalan, nomor, kelurahan, kota"></textarea>
                </label>
                <label class="chat-form-field">
                    <span>Tautan Google Maps (opsional)</span>
                    <input type="url" name="maps_url" maxlength="500" placeholder="https://maps.google.com/... atau https://maps.app.goo.gl/...">
                </label>
                <p class="muted">Isi alamat atau tautan Google Maps yang valid. Tautan akan diverifikasi sebelum dikirim.</p>
                <button class="button chat-small-button" type="submit" :disabled="sending">Kirim Lokasi</button>
            </form>
        </details>
    </div>
</template>