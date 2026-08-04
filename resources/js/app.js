import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('notificationCenter', (config) => ({
    open: false,
    loading: true,
    busy: false,
    ringing: false,
    notifications: [],
    unreadCount: 0,
    pollSeconds: 20,
    serverTime: null,
    timer: null,
    onlineHandler: null,
    toast: null,
    toastTimer: null,
    audioContext: null,
    alertedIds: new Set(),
    error: '',
    indexUrl: config.indexUrl,
    supportsVibration: 'vibrate' in navigator,
    supportsBrowserNotifications: 'Notification' in window,
    settings: {
        sound_enabled: false,
        vibration_enabled: false,
        browser_enabled: false,
        muted: false,
        muted_until: null,
        muted_until_human: null,
    },

    async init() {
        await this.fetchNotifications(true);
        const seconds = Math.max(10, Number(this.pollSeconds || 20));
        this.timer = window.setInterval(() => this.fetchNotifications(false), seconds * 1000);
        this.onlineHandler = () => this.fetchNotifications(false);
        window.addEventListener('online', this.onlineHandler);
    },

    destroy() {
        if (this.timer) window.clearInterval(this.timer);
        if (this.toastTimer) window.clearTimeout(this.toastTimer);
        if (this.onlineHandler) window.removeEventListener('online', this.onlineHandler);
        if (this.audioContext && this.audioContext.state !== 'closed') this.audioContext.close();
    },

    async togglePanel() {
        this.open = !this.open;
        if (this.open) await this.fetchNotifications(false);
    },

    async fetchNotifications(initial = false) {
        try {
            const params = !initial && this.serverTime ? { since: this.serverTime } : {};
            const { data } = await window.axios.get(config.feedUrl, { params });
            this.notifications = data.notifications;
            this.unreadCount = data.unread_count;
            this.settings = data.settings;
            this.pollSeconds = data.poll_seconds;

            if (initial) {
                data.notifications.forEach((notification) => this.alertedIds.add(notification.id));
            } else {
                const newAlerts = data.notifications.filter((notification) =>
                    data.alert_ids.includes(notification.id) && !this.alertedIds.has(notification.id)
                );

                data.alert_ids.forEach((id) => this.alertedIds.add(id));
                if (newAlerts.length > 0) this.alertFor(newAlerts[0], newAlerts.length);
            }

            this.serverTime = data.server_time;
            this.error = '';
        } catch (error) {
            if (this.open) this.error = 'Notifications could not be refreshed. The system will try again.';
        } finally {
            this.loading = false;
        }
    },

    async openNotification(notification) {
        if (!notification.read) {
            try {
                const url = config.readUrl.replace('__NOTIFICATION__', encodeURIComponent(notification.id));
                await window.axios.post(url);
                notification.read = true;
                this.unreadCount = Math.max(0, this.unreadCount - 1);
            } catch (error) {
                this.error = 'The notification could not be marked as read.';
            }
        }

        window.location.assign(notification.url || config.indexUrl);
    },

    async markAllRead() {
        this.busy = true;
        try {
            await window.axios.post(config.readAllUrl);
            this.notifications = this.notifications.map((notification) => ({ ...notification, read: true }));
            this.unreadCount = 0;
            this.error = '';
        } catch (error) {
            this.error = 'Notifications could not be marked as read.';
        } finally {
            this.busy = false;
        }
    },

    async toggleSetting(key) {
        const enabled = !this.settings[key];

        if (key === 'sound_enabled' && enabled) {
            const unlocked = await this.playChime(true);
            if (!unlocked) {
                this.error = 'Your browser blocked sound. Check the site sound permission and try again.';
                return;
            }
        }

        if (key === 'vibration_enabled' && enabled && this.supportsVibration) {
            navigator.vibrate(120);
        }

        await this.saveSettings({ [key]: enabled });
    },

    async toggleBrowserNotifications() {
        const enable = !this.settings.browser_enabled;

        if (enable) {
            if (!this.supportsBrowserNotifications) {
                this.error = 'Browser notifications are not supported on this device.';
                return;
            }

            try {
                const permission = await window.Notification.requestPermission();
                if (permission !== 'granted') {
                    this.error = 'Browser notification permission was not granted.';
                    return;
                }
            } catch (error) {
                this.error = 'Browser notifications require a secure HTTPS connection.';
                return;
            }
        }

        await this.saveSettings({ browser_enabled: enable });
    },

    async applyMute(action) {
        if (!action) return;
        await this.saveSettings({ mute_action: action });
    },

    async saveSettings(payload) {
        this.busy = true;
        try {
            const { data } = await window.axios.patch(config.preferencesUrl, payload);
            this.settings = data.settings;
            this.error = '';
        } catch (error) {
            this.error = 'Notification settings could not be saved.';
        } finally {
            this.busy = false;
        }
    },

    async alertFor(notification, count) {
        if (this.settings.muted) return;

        const alertStorageKey = `nia.notifications.last-alerted.${config.userId}`;
        const lastAlertedAt = window.localStorage.getItem(alertStorageKey);
        if (lastAlertedAt && new Date(notification.created_at) <= new Date(lastAlertedAt)) return;
        window.localStorage.setItem(alertStorageKey, notification.created_at);

        this.ringing = true;
        window.setTimeout(() => { this.ringing = false; }, 900);

        if (this.settings.sound_enabled) await this.playChime(false);
        if (this.settings.vibration_enabled && this.supportsVibration) navigator.vibrate([120, 60, 120]);

        if (
            this.settings.browser_enabled
            && this.supportsBrowserNotifications
            && window.Notification.permission === 'granted'
            && document.hidden
        ) {
            try {
                new window.Notification('NIA appointment update', {
                    body: notification.appointment_code
                        ? `${notification.appointment_code} requires your attention.`
                        : 'A workflow item requires your attention.',
                    tag: `nia-notification-${notification.id}`,
                });
            } catch (error) {
                // Some mobile browsers require service-worker notifications.
            }
        }

        this.toast = {
            title: count > 1 ? `${count} new notifications` : notification.title,
            message: notification.message,
        };
        if (this.toastTimer) window.clearTimeout(this.toastTimer);
        this.toastTimer = window.setTimeout(() => { this.toast = null; }, 5500);
    },

    async playChime(preview = false) {
        try {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (!AudioContextClass) return false;

            if (!this.audioContext || this.audioContext.state === 'closed') {
                this.audioContext = new AudioContextClass();
            }
            if (this.audioContext.state === 'suspended') await this.audioContext.resume();

            const now = this.audioContext.currentTime;
            const gain = this.audioContext.createGain();
            const first = this.audioContext.createOscillator();
            const second = this.audioContext.createOscillator();

            first.type = 'sine';
            second.type = 'sine';
            first.frequency.setValueAtTime(784, now);
            second.frequency.setValueAtTime(1046.5, now + 0.12);
            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(preview ? 0.09 : 0.075, now + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.55);

            first.connect(gain);
            second.connect(gain);
            gain.connect(this.audioContext.destination);
            first.start(now);
            first.stop(now + 0.32);
            second.start(now + 0.12);
            second.stop(now + 0.55);

            return true;
        } catch (error) {
            return false;
        }
    },
}));

Alpine.start();
