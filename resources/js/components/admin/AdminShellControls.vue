<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import AdminConfirmDialog from './AdminConfirmDialog.vue';
import AdminToastStack from './AdminToastStack.vue';

const props = defineProps({
    notifications: { type: Array, default: () => [] },
});

const menuOpen = ref(false);
const activeForm = ref(null);
const confirmation = ref({ title: '', message: '', confirmText: '' });
const notices = ref(props.notifications.map((notice, index) => ({
    id: `server-${index}`,
    ...notice,
})));
const timers = new Map();

const closeMenu = () => {
    menuOpen.value = false;
    document.getElementById('admin-sidebar')?.classList.remove('is-open');
    document.body.classList.remove('admin-menu-open');
};

const toggleMenu = () => {
    menuOpen.value = !menuOpen.value;
    document.getElementById('admin-sidebar')?.classList.toggle('is-open', menuOpen.value);
    document.body.classList.toggle('admin-menu-open', menuOpen.value);
};

const dismissNotice = (id) => {
    notices.value = notices.value.filter((notice) => notice.id !== id);
    window.clearTimeout(timers.get(id));
    timers.delete(id);
};

const pushNotice = (event) => {
    const message = event.detail?.message;
    if (typeof message !== 'string' || message.trim() === '') return;
    const id = `client-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
    notices.value.push({ id, type: event.detail.type || 'info', message });
    timers.set(id, window.setTimeout(() => dismissNotice(id), 5200));
};

const handleSubmit = (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    if (form.dataset.confirmBypass === 'true') {
        delete form.dataset.confirmBypass;
        return;
    }

    if (form.dataset.confirm) {
        event.preventDefault();
        activeForm.value = form;
        confirmation.value = {
            title: form.dataset.confirmTitle || 'Konfirmasi tindakan',
            message: form.dataset.confirm,
            confirmText: form.dataset.confirmLabel || 'Ya, lanjutkan',
        };
        return;
    }

    const submitter = event.submitter || form.querySelector('button[type="submit"], button:not([type])');
    submitter?.classList.add('is-loading');
};

const confirmAction = () => {
    const form = activeForm.value;
    activeForm.value = null;
    if (!form) return;
    form.dataset.confirmBypass = 'true';
    form.requestSubmit();
};

const cancelAction = () => {
    activeForm.value = null;
};

const handleKeydown = (event) => {
    if (event.key === 'Escape') closeMenu();
};

const handleResize = () => {
    if (window.innerWidth > 980) closeMenu();
};

onMounted(() => {
    document.body.classList.add('admin-enhanced');
    document.addEventListener('submit', handleSubmit, true);
    document.addEventListener('keydown', handleKeydown);
    document.addEventListener('admin:toast', pushNotice);
    window.addEventListener('resize', handleResize);
    document.querySelector('[data-admin-flash-fallback]')?.setAttribute('hidden', '');
    notices.value.forEach((notice) => {
        timers.set(notice.id, window.setTimeout(() => dismissNotice(notice.id), 5200));
    });
});

onUnmounted(() => {
    closeMenu();
    document.body.classList.remove('admin-enhanced');
    document.removeEventListener('submit', handleSubmit, true);
    document.removeEventListener('keydown', handleKeydown);
    document.removeEventListener('admin:toast', pushNotice);
    window.removeEventListener('resize', handleResize);
    timers.forEach((timer) => window.clearTimeout(timer));
});
</script>

<template>
    <button
        class="admin-menu-toggle"
        type="button"
        :aria-expanded="menuOpen"
        aria-controls="admin-sidebar"
        :aria-label="menuOpen ? 'Tutup navigasi admin' : 'Buka navigasi admin'"
        @click="toggleMenu"
    >
        <svg v-if="!menuOpen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M4 7h16M4 12h16M4 17h16"/>
        </svg>
        <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="m6 6 12 12M18 6 6 18"/>
        </svg>
    </button>

    <Teleport to="body">
        <Transition name="admin-drawer">
            <button
                v-if="menuOpen"
                class="admin-drawer-backdrop"
                type="button"
                aria-label="Tutup navigasi admin"
                @click="closeMenu"
            />
        </Transition>
    </Teleport>

    <AdminConfirmDialog
        :visible="Boolean(activeForm)"
        :title="confirmation.title"
        :message="confirmation.message"
        :confirm-text="confirmation.confirmText"
        @confirm="confirmAction"
        @cancel="cancelAction"
    />
    <AdminToastStack :notices="notices" @dismiss="dismissNotice" />
</template>
