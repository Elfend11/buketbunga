<script setup>
import { nextTick, ref, watch } from 'vue';

const props = defineProps({
    visible: { type: Boolean, default: false },
    title: { type: String, default: 'Konfirmasi tindakan' },
    message: { type: String, default: 'Lanjutkan tindakan ini?' },
    confirmText: { type: String, default: 'Lanjutkan' },
});

const emit = defineEmits(['confirm', 'cancel']);
const confirmButton = ref(null);

watch(() => props.visible, async (visible) => {
    if (visible) {
        await nextTick();
        confirmButton.value?.focus();
    }
});
</script>

<template>
    <Teleport to="body">
        <Transition name="admin-modal">
            <div
                v-if="visible"
                class="admin-modal-backdrop"
                @click.self="emit('cancel')"
                @keydown.esc="emit('cancel')"
            >
                <section
                    class="admin-confirm-dialog"
                    role="alertdialog"
                    aria-modal="true"
                    :aria-label="title"
                    tabindex="-1"
                >
                    <span class="admin-confirm-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path d="M12 3.5 21 20H3L12 3.5Z"/>
                            <path d="M12 9v4.5M12 17.2h.01"/>
                        </svg>
                    </span>
                    <div class="admin-confirm-copy">
                        <h2>{{ title }}</h2>
                        <p>{{ message }}</p>
                    </div>
                    <div class="admin-confirm-actions">
                        <button class="button button-secondary" type="button" @click="emit('cancel')">
                            Batal
                        </button>
                        <button
                            ref="confirmButton"
                            class="button button-danger"
                            type="button"
                            @click="emit('confirm')"
                        >
                            {{ confirmText }}
                        </button>
                    </div>
                </section>
            </div>
        </Transition>
    </Teleport>
</template>
