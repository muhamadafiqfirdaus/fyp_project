<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, Check } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { AppNotification, NotificationsPayload } from '@/types/auth';

type Variant = 'header' | 'sidebar';

const props = withDefaults(defineProps<{ variant?: Variant }>(), {
    variant: 'sidebar',
});

const page = usePage();
const notifications = computed<NotificationsPayload>(
    () =>
        (page.props.notifications as NotificationsPayload | null) ?? {
            unread_count: 0,
            recent: [],
        },
);

const unreadCount = computed(() => notifications.value.unread_count ?? 0);
const badgeLabel = computed(() =>
    unreadCount.value > 9 ? '9+' : String(unreadCount.value),
);
const recent = computed<AppNotification[]>(
    () => notifications.value.recent ?? [],
);

const triggerClasses = computed(() => {
    if (props.variant === 'header') {
        return 'relative h-9 w-9 text-white/75 hover:bg-white/10 hover:text-white';
    }

    return 'relative h-9 w-9';
});

const badgeClasses = computed(() => {
    if (props.variant === 'header') {
        return 'absolute -top-1 -right-1 inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-destructive px-1 text-[10px] font-semibold text-destructive-foreground';
    }

    return 'absolute -top-1 -right-1 inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-destructive px-1 text-[10px] font-semibold text-destructive-foreground';
});

function timeAgo(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const then = new Date(iso).getTime();

    if (Number.isNaN(then)) {
        return '';
    }

    const seconds = Math.max(1, Math.floor((Date.now() - then) / 1000));

    if (seconds < 60) {
        return seconds + 's ago';
    }

    const minutes = Math.floor(seconds / 60);

    if (minutes < 60) {
        return minutes + 'm ago';
    }

    const hours = Math.floor(minutes / 60);

    if (hours < 24) {
        return hours + 'h ago';
    }

    const days = Math.floor(hours / 24);

    if (days < 7) {
        return days + 'd ago';
    }

    return new Date(iso).toLocaleDateString();
}

function notificationTitle(notification: AppNotification): string {
    return (notification.data.title as string) ?? 'Notification';
}

function notificationMessage(notification: AppNotification): string {
    return (notification.data.message as string) ?? '';
}

function notificationUrl(notification: AppNotification): string {
    return (notification.data.url as string) ?? '#';
}

function handleClick(notification: AppNotification, event: Event): void {
    if (notification.read_at === null) {
        router.patch(
            '/notifications/' + notification.id + '/read',
            {},
            { preserveScroll: true, preserveState: true, only: [] },
        );
    }

    const url = notificationUrl(notification);

    if (url === '#') {
        event.preventDefault();
    }
}

function markAllRead(): void {
    if (unreadCount.value === 0) {
        return;
    }

    router.patch(
        '/notifications/read-all',
        {},
        { preserveScroll: true, preserveState: true, only: ['notifications'] },
    );
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger :as-child="true">
            <Button
                variant="ghost"
                size="icon"
                :class="triggerClasses"
                aria-label="Notifications"
            >
                <Bell class="size-5" />
                <span v-if="unreadCount > 0" :class="badgeClasses">
                    {{ badgeLabel }}
                </span>
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="end" class="w-80 p-0">
            <div class="flex items-center justify-between gap-2 px-3 py-2.5">
                <DropdownMenuLabel class="p-0 text-sm font-semibold">
                    Notifications
                </DropdownMenuLabel>

                <button
                    type="button"
                    class="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground transition hover:text-foreground disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="unreadCount === 0"
                    @click="markAllRead"
                >
                    <Check class="size-3" />
                    Mark all read
                </button>
            </div>

            <DropdownMenuSeparator class="m-0" />

            <div
                v-if="recent.length === 0"
                class="px-4 py-8 text-center text-xs text-muted-foreground"
            >
                You are all caught up.
            </div>

            <div v-else class="max-h-80 overflow-y-auto">
                <DropdownMenuItem
                    v-for="notification in recent"
                    :key="notification.id"
                    :as-child="true"
                    class="cursor-pointer items-start gap-2 px-3 py-2.5"
                >
                    <Link
                        :href="notificationUrl(notification)"
                        class="flex w-full items-start gap-2"
                        @click="handleClick(notification, $event)"
                    >
                        <span
                            class="mt-1 inline-block size-2 shrink-0 rounded-full"
                            :class="
                                notification.read_at === null
                                    ? 'bg-primary'
                                    : 'bg-transparent'
                            "
                            aria-hidden="true"
                        />
                        <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                            <span
                                class="truncate text-sm font-medium text-foreground"
                            >
                                {{ notificationTitle(notification) }}
                            </span>
                            <span
                                v-if="notificationMessage(notification)"
                                class="line-clamp-2 text-xs text-muted-foreground"
                            >
                                {{ notificationMessage(notification) }}
                            </span>
                            <span class="text-[10px] text-muted-foreground/80">
                                {{ timeAgo(notification.created_at) }}
                            </span>
                        </span>
                    </Link>
                </DropdownMenuItem>
            </div>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
