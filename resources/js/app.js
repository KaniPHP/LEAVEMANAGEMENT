import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

if (window.REVERB_APP_KEY) {
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: window.REVERB_APP_KEY,
        wsHost: window.REVERB_HOST || '127.0.0.1',
        wsPort: Number(window.REVERB_PORT || 8080),
        wssPort: Number(window.REVERB_PORT || 8080),
        forceTLS: false,
        enabledTransports: ['ws', 'wss'],
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
        },
    });

    const userId = document.querySelector('meta[name="user-id"]')?.content;
    if (userId) {
        window.Echo.private(`App.Models.User.${userId}`)
            .notification((payload) => {
                let badge = document.querySelector('.notification-badge');
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'notification-badge';
                    document.querySelector('.notification-wrap')?.appendChild(badge);
                }
                badge.textContent = String((Number(badge.textContent) || 0) + 1);

                const menu = document.querySelector('.notification-menu');
                const item = document.createElement('a');
                item.className = 'notification-item unread';
                item.href = payload.url || '/dashboard';
                item.dataset.notificationId = payload.id || '';
                item.dataset.readUrl = payload.id ? `/notifications/${payload.id}/read` : '';
                item.innerHTML = `<strong>${payload.message || 'Leave update'}</strong><span>Just now</span><span class="notification-status">Unread</span>`;
                menu?.insertBefore(item, menu.children[1] || null);
            });
    }
}
