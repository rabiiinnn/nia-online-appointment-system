@php
    $notificationCenterConfig = [
        'feedUrl' => route('notifications.feed'),
        'readUrl' => route('notifications.read', ['notification' => '__NOTIFICATION__']),
        'readAllUrl' => route('notifications.read-all'),
        'preferencesUrl' => route('notifications.preferences'),
        'indexUrl' => route('notifications.index'),
        'userId' => auth()->id(),
    ];
@endphp

<div
    class="relative"
    x-data="notificationCenter({{ \Illuminate\Support\Js::from($notificationCenterConfig) }})"
    x-init="init()"
    @click.outside="open = false"
>
    <button
        type="button"
        class="relative inline-flex h-10 w-10 items-center justify-center rounded-full text-gray-500 transition hover:bg-blue-50 hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
        :class="ringing ? 'text-blue-700 bg-blue-50' : ''"
        @click="togglePanel()"
        :aria-expanded="open.toString()"
        :aria-label="unreadCount ? `${unreadCount} unread notifications` : 'Notifications'"
        title="Notifications"
    >
        <svg
            class="h-6 w-6"
            :class="ringing ? 'notification-bell-ring' : ''"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="1.8"
            aria-hidden="true"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022 23.848 23.848 0 0 0 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>

        <span
            x-cloak
            x-show="unreadCount > 0"
            x-text="unreadCount > 99 ? '99+' : unreadCount"
            class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full border-2 border-white bg-red-600 px-1 text-[10px] font-bold leading-none text-white"
        ></span>
    </button>

    <template x-if="open">
    <div class="fixed inset-x-3 top-[4.25rem] z-50 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-11 sm:w-[26rem]">
        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
            <div>
                <h2 class="font-semibold text-gray-900">Notifications</h2>
                <p class="text-xs text-gray-500" x-text="unreadCount ? `${unreadCount} unread` : 'You are up to date'"></p>
            </div>
            <button
                type="button"
                class="text-xs font-semibold text-blue-700 hover:text-blue-900 disabled:cursor-not-allowed disabled:text-gray-400"
                :disabled="unreadCount === 0 || busy"
                @click="markAllRead()"
            >
                Mark all read
            </button>
        </div>

        <div class="border-b border-gray-100 bg-gray-50 px-4 py-3">
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="notification-control"
                    :class="settings.sound_enabled ? 'notification-control-active' : ''"
                    @click="toggleSetting('sound_enabled')"
                >
                    <span x-text="settings.sound_enabled ? 'Sound on' : 'Sound off'"></span>
                </button>
                <button
                    type="button"
                    class="notification-control"
                    :class="settings.vibration_enabled ? 'notification-control-active' : ''"
                    x-show="supportsVibration"
                    @click="toggleSetting('vibration_enabled')"
                >
                    <span x-text="settings.vibration_enabled ? 'Vibration on' : 'Vibration off'"></span>
                </button>
                <button
                    type="button"
                    class="notification-control"
                    :class="settings.browser_enabled ? 'notification-control-active' : ''"
                    x-show="supportsBrowserNotifications"
                    @click="toggleBrowserNotifications()"
                >
                    <span x-text="settings.browser_enabled ? 'Browser alerts on' : 'Browser alerts off'"></span>
                </button>
            </div>

            <div class="mt-2 flex items-center justify-between gap-3">
                <p class="text-xs text-gray-500" x-show="!settings.muted">Only actionable updates make a short sound.</p>
                <p class="text-xs font-medium text-amber-700" x-show="settings.muted" x-text="`Muted until ${settings.muted_until_human}`"></p>
                <select
                    class="rounded-lg border-gray-300 py-1 pl-2 pr-7 text-xs focus:border-blue-500 focus:ring-blue-500"
                    @change="applyMute($event.target.value); $event.target.value = ''"
                    aria-label="Mute notification alerts"
                >
                    <option value="">Alert options</option>
                    <option value="one_hour">Mute 1 hour</option>
                    <option value="tomorrow">Mute until tomorrow</option>
                    <option value="unmute" x-show="settings.muted">Resume alerts</option>
                </select>
            </div>

            <p x-cloak x-show="error" x-text="error" class="mt-2 text-xs font-medium text-red-700"></p>
        </div>

        <div class="max-h-[26rem] overflow-y-auto" aria-live="polite">
            <div x-show="loading" class="px-4 py-8 text-center text-sm text-gray-500">Loading notifications…</div>
            <div x-show="!loading && notifications.length === 0" class="px-4 py-10 text-center">
                <svg class="mx-auto h-9 w-9 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0 1 18 14.158V11a6.002 6.002 0 0 0-4-5.659V5a2 2 0 1 0-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9" />
                </svg>
                <p class="mt-2 text-sm font-medium text-gray-700">No notifications yet</p>
                <p class="mt-1 text-xs text-gray-500">Appointment updates will appear here.</p>
            </div>

            <template x-for="notification in notifications" :key="notification.id">
                <button
                    type="button"
                    class="flex w-full gap-3 border-b border-gray-100 px-4 py-3 text-left transition hover:bg-blue-50/60"
                    :class="notification.read ? 'bg-white' : 'bg-blue-50/40'"
                    @click="openNotification(notification)"
                >
                    <span
                        class="mt-1 h-2.5 w-2.5 flex-none rounded-full"
                        :class="notification.read ? 'bg-gray-200' : (notification.priority === 'urgent' ? 'bg-red-600' : 'bg-blue-600')"
                        aria-hidden="true"
                    ></span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-start justify-between gap-2">
                            <span class="text-sm font-semibold text-gray-900" x-text="notification.title"></span>
                            <span class="whitespace-nowrap text-[11px] text-gray-400" x-text="notification.created_at_human"></span>
                        </span>
                        <span class="mt-0.5 block text-xs leading-5 text-gray-600" x-text="notification.message"></span>
                        <span x-show="notification.appointment_code" class="mt-1 block text-[11px] font-semibold tracking-wide text-blue-700" x-text="notification.appointment_code"></span>
                    </span>
                </button>
            </template>
        </div>

        <a :href="indexUrl" class="block bg-gray-50 px-4 py-3 text-center text-sm font-semibold text-blue-700 hover:bg-gray-100">
            View notification history
        </a>
    </div>
    </template>

    <div
        x-cloak
        x-show="toast"
        x-transition
        class="fixed right-4 top-20 z-[60] max-w-sm rounded-xl border border-blue-100 bg-white px-4 py-3 shadow-xl"
        role="status"
    >
        <p class="text-sm font-semibold text-gray-900" x-text="toast?.title"></p>
        <p class="mt-0.5 text-xs text-gray-600" x-text="toast?.message"></p>
    </div>
</div>
