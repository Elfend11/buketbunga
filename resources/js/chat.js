import { createApp } from 'vue';
import Chat from './components/Chat.vue';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('chat-vue-root');
    if (!root) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const conversationId = root.dataset.conversationId || null;

    let initialMessages = [];
    try {
        initialMessages = JSON.parse(root.dataset.initialMessages || '[]');
    } catch (error) {
        initialMessages = [];
    }

    const app = createApp(Chat, {
        messages: initialMessages,
        messagesUrl: root.dataset.messagesUrl || '',
        lastId: Number(root.dataset.lastId) || 0,
        pollInterval: Math.max(2000, Number(root.dataset.pollInterval) || 4000),
        conversation: {
            id: conversationId,
            user_name: '',
        },
        csrfToken,
    });

    app.mount('#chat-vue-root');
});