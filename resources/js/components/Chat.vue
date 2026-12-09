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
const attachOpen = ref(false);
const attachTab = ref('photo');
const attachRef = ref(null);
const composerInput = ref(null);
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
const trackRef = ref(null);

const nearBottom = (threshold = 120) => {
    const el = messagesRef.value;
    if (!el) return false;
    return el.scrollHeight - el.scrollTop - el.clientHeight < threshold;
};

const scrollToBottom = () => {
    const el = messagesRef.value;
    if (el) el.scrollTop = el.scrollHeight;
};

let trackObserver = null;
const observeTrackGrowth = () => {
    if (typeof ResizeObserver === 'undefined' || !trackRef.value) return;
    trackObserver?.disconnect();
    trackObserver = new ResizeObserver(() => {
        // Images and fonts can grow the log after the first scroll. Keep the
        // reader pinned only when they were already at the newest message.
        if (nearBottom(160)) scrollToBottom();
    });
    trackObserver.observe(trackRef.value);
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
        if (Array.isArray(payload.product_cards)) {
            refreshProductCards(payload.product_cards);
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
    if (forceScroll) nextTick(scrollToBottom);
};

const refreshProductCards = (productCards) => {
    const cardsById = new Map(productCards.map((message) => [Number(message.id), message]));
    for (const message of chatMessages.value) {
        if (message.message_type !== TYPE.PRODUCT_CARD) continue;
        const latest = cardsById.get(Number(message.id));
        if (!latest) continue;
        message.metadata = latest.metadata;
        message.product_id = latest.product_id;
    }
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

const toggleAttach = () => {
    attachOpen.value = !attachOpen.value;
};

const closeAttach = () => {
    attachOpen.value = false;
};

const autoGrowComposer = () => {
    const el = composerInput.value;
    if (!el) return;
    el.style.height = 'auto';
    el.style.height = `${Math.min(el.scrollHeight, 108)}px`;
};

const handleComposerKeydown = (event) => {
    if (event.key !== 'Enter' || event.shiftKey || event.isComposing) return;
    event.preventDefault();
    const form = event.target.closest('form');
    if (form && typeof form.requestSubmit === 'function') {
        form.requestSubmit();
    }
};

const handleDocumentPointerDown = (event) => {
    if (!attachOpen.value) return;
    if (attachRef.value && !attachRef.value.contains(event.target)) {
        closeAttach();
    }
};

const handleDocumentKeydown = (event) => {
    if (event.key === 'Escape' && attachOpen.value) {
        closeAttach();
    }
};

const submitForm = async (form, event) => {
    if (event) event.preventDefault();
    const submitButton = form.querySelector('button[type="submit"]');
    const previousLabel = submitButton ? submitButton.textContent : '';
    const isIconButton = Boolean(submitButton && submitButton.hasAttribute('data-icon-button'));
    inlineError.value = null;

    if (submitButton) {
        submitButton.disabled = true;
        if (!isIconButton) submitButton.textContent = 'Mengirim...';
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
        const cityField = form.querySelector('input[name="city"]');
        if (cityField) cityField.value = '';
        const mapsField = form.querySelector('input[name="maps_url"]');
        if (mapsField) mapsField.value = '';
        const attachPopover = form.closest('[data-attach-popover]');
        if (attachPopover) closeAttach();

        nextTick(() => {
            autoGrowComposer();
            scrollToBottom();
            window.requestAnimationFrame(scrollToBottom);
        });
    } catch (error) {
        setError('Pesan belum dapat dikirim. Periksa koneksi lalu coba lagi.');
    } finally {
        sending.value = false;
        if (submitButton) {
            submitButton.disabled = false;
            if (!isIconButton) submitButton.textContent = previousLabel;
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
        const customPageUrl = choice.detail_url || message.metadata?.custom_page_url;
        if (!customPageUrl) {
            setError('Tautan formulir custom bouquet belum tersedia. Silakan coba kembali dari menu layanan.');
            return;
        }
        window.location.assign(customPageUrl);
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
    void submitForm(form).finally(() => form.remove());
};

const handleVisibilityChange = () => {
    if (document.hidden) {
        stopPolling();
    } else {
        void poll();
        startPolling();
    }
};

const settleInitialScroll = () => {
    nextTick(() => {
        scrollToBottom();
        window.requestAnimationFrame(() => {
            scrollToBottom();
            if (document.fonts?.ready) {
                document.fonts.ready.then(() => window.requestAnimationFrame(scrollToBottom));
            }
        });
    });
};

onMounted(() => {
    settleInitialScroll();
    observeTrackGrowth();
    startPolling();
    document.addEventListener('visibilitychange', handleVisibilityChange);
    document.addEventListener('pointerdown', handleDocumentPointerDown);
    document.addEventListener('keydown', handleDocumentKeydown);
});

onUnmounted(() => {
    stopPolling();
    trackObserver?.disconnect();
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    document.removeEventListener('pointerdown', handleDocumentPointerDown);
    document.removeEventListener('keydown', handleDocumentKeydown);
    if (imagePreview.value?.previewUrl) {
        URL.revokeObjectURL(imagePreview.value.previewUrl);
    }
});
</script>

<template>
    <div class="chat-messages" data-chat-messages role="log" aria-live="polite" aria-relevant="additions" ref="messagesRef">
        <div class="chat-message-track" ref="trackRef">
        <article
            v-for="message in chatMessages"
            :key="message.id"
            class="chat-message"
            :class="[
                'chat-message--' + senderClass(message),
                {
                    'chat-message--with-choices': message.message_type === TYPE.MENU
                        && Array.isArray(message.metadata?.choices)
                        && message.metadata.choices.length > 0,
                },
            ]"
            data-message-id="message.id"
            data-message-type="message.message_type"
        >
            <div class="chat-message-meta">
                <span class="chat-sender">{{ senderLabel(message) }}</span>
                <time :datetime="message.created_at">{{ messageTime(message) }}</time>
            </div>

            <a
                v-if="message.message_type === TYPE.IMAGE && message.attachment_url"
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

            <div v-if="message.body" class="chat-bubble">{{ message.body }}</div>

            <div v-if="message.message_type === TYPE.LOCATION" class="chat-location">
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

            <div v-if="message.message_type === TYPE.PRODUCT_CARD" class="chat-product-card">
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
                    <span class="chat-product-availability"
                          :class="{ 'is-unavailable': message.metadata?.is_available === false }">
                        {{ message.metadata?.availability_label ?? 'Ketersediaan mengikuti katalog' }}
                    </span>
                    <span v-if="message.metadata?.is_available !== false" class="chat-product-price">
                        Rp {{ formatPrice(message.metadata?.price ?? 0) }}
                    </span>
                    <div class="chat-product-actions">
                        <a
                            v-if="message.metadata?.is_available !== false && message.metadata?.detail_url"
                            class="button button-secondary chat-small-button"
                            :href="message.metadata.detail_url"
                        >Lihat Detail</a>
                        <form
                            v-if="message.metadata?.is_available !== false && message.metadata?.product_id"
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

            <div v-if="message.message_type === TYPE.ORDER_SUMMARY" class="chat-order-card">
                <div class="chat-order-head">
                    <strong>{{ message.metadata?.order_code ?? 'Ringkasan pesanan' }}</strong>
                    <span class="status" :class="'status--' + (message.metadata?.status ?? 'draft')">
                        {{ message.metadata?.status_label ?? 'Draft pesanan' }}
                    </span>
                </div>
                <div
                    v-if="message.metadata?.order_type === 'custom' && message.metadata.custom_details"
                    class="chat-order-custom-summary"
                >
                    <dl class="chat-order-custom-details">
                        <template v-if="message.metadata.custom_details.customer_name">
                            <dt>Nama pemesan</dt>
                            <dd>{{ message.metadata.custom_details.customer_name }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.flower_type">
                            <dt>Jenis bunga</dt>
                            <dd>{{ message.metadata.custom_details.flower_type }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.color_theme">
                            <dt>Tema warna</dt>
                            <dd>{{ message.metadata.custom_details.color_theme }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.size">
                            <dt>Ukuran</dt>
                            <dd>{{ message.metadata.custom_details.size }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.reference_product">
                            <dt>Referensi katalog</dt>
                            <dd>{{ message.metadata.custom_details.reference_product }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.catalog_options">
                            <dt>Opsi katalog</dt>
                            <dd>{{ message.metadata.custom_details.catalog_options }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.catalog_add_ons">
                            <dt>Add-on katalog</dt>
                            <dd>{{ message.metadata.custom_details.catalog_add_ons }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.reference_price_breakdown">
                            <dt>Rincian harga acuan</dt>
                            <dd>{{ message.metadata.custom_details.reference_price_breakdown }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.reference_estimated_total">
                            <dt>Estimasi katalog</dt>
                            <dd>{{ message.metadata.custom_details.reference_estimated_total }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.reference_price_note">
                            <dt>Catatan harga</dt>
                            <dd>{{ message.metadata.custom_details.reference_price_note }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.budget">
                            <dt>Budget pelanggan</dt>
                            <dd>Rp {{ formatPrice(message.metadata.custom_details.budget) }} (estimasi)</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.occasion">
                            <dt>Momen</dt>
                            <dd>{{ message.metadata.custom_details.occasion }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.needed_date">
                            <dt>Tanggal dibutuhkan</dt>
                            <dd>{{ message.metadata.custom_details.needed_date }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.wrapping_request">
                            <dt>Wrapping/finishing</dt>
                            <dd>{{ message.metadata.custom_details.wrapping_request }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.greeting_card">
                            <dt>Kartu ucapan</dt>
                            <dd>{{ message.metadata.custom_details.greeting_card }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.special_notes">
                            <dt>Catatan khusus</dt>
                            <dd>{{ message.metadata.custom_details.special_notes }}</dd>
                        </template>
                        <template v-if="message.metadata.custom_details.reference_image_name">
                            <dt>Foto referensi</dt>
                            <dd>{{ message.metadata.custom_details.reference_image_name }}</dd>
                        </template>
                        <dt>Estimasi budget</dt>
                        <dd>
                            {{ Number(message.metadata.custom_details.budget) > 0
                                ? 'Rp ' + formatPrice(message.metadata.custom_details.budget)
                                : 'Belum ditentukan' }}
                        </dd>
                    </dl>
                    <a
                        v-if="message.metadata.custom_details.reference_image_url"
                        class="chat-order-reference-image"
                        :href="message.metadata.custom_details.reference_image_url"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <img :src="message.metadata.custom_details.reference_image_url" alt="Foto referensi custom bouquet">
                        <span>Lihat foto referensi</span>
                    </a>
                    <p class="chat-order-budget-note">Budget ini hanya acuan. Harga final dikonfirmasi owner sebelum pesanan diproses.</p>
                </div>
                <template v-else>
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
                </template>
            </div>

            <div
                v-if="message.message_type === TYPE.MENU && Array.isArray(message.metadata?.choices) && message.metadata.choices.length"
                class="chat-choices"
                role="group"
                aria-label="Pilihan menu Asisten BLOOMÉ"
            >
                <button
                    v-for="choice in message.metadata.choices"
                    :key="choice.key"
                    class="button button-secondary chat-small-button"
                    type="button"
                    :disabled="sending"
                    @click="handleMenuChoice(message, choice)"
                >{{ choice.label ?? (choice.key ?? 'Pilih') }}</button>
            </div>
        </article>
        </div>
    </div>

    <div class="chat-composer chat-composer--app">
        <div v-if="inlineError" class="alert alert-error chat-inline-error" role="alert">{{ inlineError }}</div>

        <div class="chat-composer-bar">
            <div class="chat-attach" ref="attachRef">
                <button
                    class="chat-attach-button"
                    type="button"
                    :aria-expanded="attachOpen ? 'true' : 'false'"
                    aria-label="Buka lampiran"
                    title="Lampiran"
                    @click="toggleAttach"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21.4 11.05 12.3 20.15a5.5 5.5 0 0 1-7.78-7.78l9.9-9.9a3.67 3.67 0 1 1 5.18 5.19l-9.9 9.9a1.83 1.83 0 1 1-2.6-2.6l9.2-9.2"/>
                    </svg>
                </button>

                <div v-show="attachOpen" class="chat-attach-popover" data-attach-popover>
                    <div class="chat-attach-head">
                        <div class="chat-attach-tabs" role="tablist" aria-label="Jenis lampiran">
                            <button
                                class="chat-attach-tab"
                                :class="{ 'is-active': attachTab === 'photo' }"
                                type="button"
                                role="tab"
                                :aria-selected="attachTab === 'photo' ? 'true' : 'false'"
                                @click="attachTab = 'photo'"
                            >Foto</button>
                            <button
                                class="chat-attach-tab"
                                :class="{ 'is-active': attachTab === 'location' }"
                                type="button"
                                role="tab"
                                :aria-selected="attachTab === 'location' ? 'true' : 'false'"
                                @click="attachTab = 'location'"
                            >Lokasi</button>
                        </div>
                        <button class="chat-attach-close" type="button" aria-label="Tutup lampiran" @click="closeAttach">×</button>
                    </div>

                    <form
                        v-show="attachTab === 'photo'"
                        class="chat-form chat-photo-form"
                        method="POST"
                        :action="props.messagesUrl.replace('/messages', '') + '/image'"
                        enctype="multipart/form-data"
                        data-chat-ajax
                        @submit="handleSubmit"
                    >
                        <input type="hidden" name="_token" :value="props.csrfToken">
                        <label class="chat-file-field">
                            <span>Pilih foto</span>
                            <input
                                type="file"
                                name="image"
                                accept="image/jpeg,image/png,image/webp"
                                required
                                data-image-input
                                @change="handleImageChange"
                            >
                        </label>
                        <p class="chat-attach-hint">JPG, PNG, atau WebP.</p>

                        <div v-if="imagePreview" class="chat-upload" data-image-preview-wrap>
                            <img class="chat-image-preview" data-image-preview :src="imagePreview.previewUrl" :alt="'Pratinjau ' + imagePreview.name">
                            <div class="chat-upload-meta">
                                <span class="chat-upload-name" data-image-name>{{ imagePreview.name }} · {{ imagePreview.size }}</span>
                                <button class="chat-upload-remove" type="button" data-image-clear @click="clearImage">Hapus foto</button>
                            </div>
                        </div>

                        <label v-if="imagePreview" class="chat-form-field chat-form-field--compact">
                            <span>Keterangan foto (opsional)</span>
                            <input type="text" name="caption" maxlength="500" placeholder="Contoh: referensi warna wrapping">
                        </label>

                        <button class="button chat-attach-submit" type="submit" :disabled="sending">Kirim Foto</button>
                    </form>

                    <form
                        v-show="attachTab === 'location'"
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
                            <span>Kota / lokasi pengantaran</span>
                            <input type="text" name="city" maxlength="100" list="bloome-city-options" placeholder="Contoh: Samarinda atau Balikpapan">
                        </label>
                        <datalist id="bloome-city-options">
                            <option value="Samarinda"></option>
                            <option value="Balikpapan"></option>
                        </datalist>
                        <label class="chat-form-field">
                            <span>Alamat lengkap</span>
                            <textarea name="address" rows="2" maxlength="500" placeholder="Nama jalan, nomor, kelurahan, kota"></textarea>
                        </label>
                        <label class="chat-form-field">
                            <span>Tautan Google Maps (opsional)</span>
                            <input type="url" name="maps_url" maxlength="500" placeholder="https://maps.google.com/... atau https://maps.app.goo.gl/...">
                        </label>
                        <p class="muted chat-attach-hint">Isi alamat atau tautan Google Maps yang valid.</p>
                        <button class="button chat-attach-submit" type="submit" :disabled="sending">Kirim Lokasi</button>
                    </form>
                </div>
            </div>

            <form class="chat-form chat-text-form" method="POST" :action="props.messagesUrl" data-chat-ajax @submit="handleSubmit">
                <input type="hidden" name="_token" :value="props.csrfToken">
                <textarea
                    ref="composerInput"
                    name="body"
                    rows="1"
                    maxlength="2000"
                    required
                    placeholder="Tulis pesan..."
                    aria-label="Tulis pesan"
                    @input="autoGrowComposer"
                    @keydown="handleComposerKeydown"
                ></textarea>
                <button class="chat-send-button" type="submit" :disabled="sending" aria-label="Kirim pesan" title="Kirim pesan" data-icon-button>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m4.5 12 15-7-4.6 15-3.3-6.2L4.5 12Z"/>
                        <path d="m11.6 13.8 4.2-4.2"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</template>