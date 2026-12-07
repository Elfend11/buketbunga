import { createApp } from 'vue';
import AdminShellControls from './components/admin/AdminShellControls.vue';
import AdminMoneyField from './components/admin/AdminMoneyField.vue';

document.addEventListener('DOMContentLoaded', () => {
    const controlsRoot = document.querySelector('[data-admin-controls]');
    if (controlsRoot) {
        const notificationsElement = document.querySelector('#admin-notifications');
        let notifications = [];

        try {
            notifications = JSON.parse(notificationsElement?.textContent || '[]');
        } catch (error) {
            console.error('Gagal membaca notifikasi admin.', error);
            notifications = [];
        }

        createApp(AdminShellControls, { notifications }).mount(controlsRoot);
    }

    document.querySelectorAll('[data-admin-money-field]').forEach((root) => {
        const { fieldId, name, label, value, min, step, required, error } = root.dataset;
        createApp(AdminMoneyField, { fieldId, name, label, value, min, step, required, error }).mount(root);
    });
});
