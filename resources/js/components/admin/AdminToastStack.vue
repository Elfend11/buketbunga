<script setup>
defineProps({
    notices: { type: Array, default: () => [] },
});

const emit = defineEmits(['dismiss']);
</script>

<template>
    <Teleport to="body">
        <TransitionGroup
            name="admin-toast"
            tag="div"
            class="admin-toast-stack"
            aria-live="polite"
            aria-relevant="additions removals"
        >
            <article
                v-for="notice in notices"
                :key="notice.id"
                class="admin-toast"
                :class="`admin-toast--${notice.type}`"
                :role="notice.type === 'error' ? 'alert' : 'status'"
            >
                <span class="admin-toast-mark" aria-hidden="true">
                    <svg v-if="notice.type === 'success'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m5 12.5 4.2 4.2L19 7"/>
                    </svg>
                    <svg v-else-if="notice.type === 'error'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m7 7 10 10M17 7 7 17"/>
                    </svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="8.5"/>
                        <path d="M12 11v5M12 8h.01"/>
                    </svg>
                </span>
                <p>{{ notice.message }}</p>
                <button type="button" aria-label="Tutup notifikasi" @click="emit('dismiss', notice.id)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="m7 7 10 10M17 7 7 17"/>
                    </svg>
                </button>
            </article>
        </TransitionGroup>
    </Teleport>
</template>
