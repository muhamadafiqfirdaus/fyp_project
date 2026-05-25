<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BriefcaseBusiness,
    CalendarDays,
    ChevronDown,
    Inbox,
    LayoutGrid,
    Menu,
    MessageCircle,
    Trophy,
    UserRound,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NotificationBell from '@/components/NotificationBell.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { dashboard } from '@/routes';
import type { BreadcrumbItem, NavItem } from '@/types';
import type { User } from '@/types/auth';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const auth = computed(() => page.props.auth);
const user = computed(() => page.props.auth.user as User);
const { isCurrentUrl } = useCurrentUrl();
const roleLabel = computed(
    () => user.value.role.charAt(0).toUpperCase() + user.value.role.slice(1),
);
const dashboardHref = computed(() =>
    user.value.role === 'admin' ? '/admin/dashboard' : dashboard(),
);

const navItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboardHref.value,
            icon: LayoutGrid,
        },
    ];

    if (user.value.role === 'alumni') {
        items.push({
            title: 'Engagement',
            href: '/alumni/engagement',
            icon: Trophy,
        });
    }

    if (user.value.role === 'student' || user.value.role === 'alumni') {
        items.push(
            {
                title: 'Jobs & internships',
                href: '/postings',
                icon: BriefcaseBusiness,
            },
            {
                title: 'Alumni directory',
                href: '/alumni-directory',
                icon: Users,
            },
            {
                title: 'Mentorship',
                href: '/mentorship',
                icon: MessageCircle,
            },
            {
                title: 'Events',
                href: '/events',
                icon: CalendarDays,
            },
        );
    }

    if (
        user.value.role === 'student' ||
        user.value.role === 'alumni' ||
        user.value.role === 'employer'
    ) {
        items.push({
            title: 'Messages',
            href: '/messages',
            icon: Inbox,
        });
    }

    if (user.value.role === 'employer' || user.value.role === 'alumni') {
        items.push({
            title: 'My postings',
            href:
                user.value.role === 'alumni'
                    ? '/alumni/postings'
                    : '/employer/postings',
            icon: BriefcaseBusiness,
        });
    }

    if (user.value.role === 'admin') {
        items.push(
            {
                title: 'User approvals',
                href: '/admin/user-approvals',
                icon: UserCheck,
            },
            {
                title: 'Posting approvals',
                href: '/admin/posting-approvals',
                icon: BriefcaseBusiness,
            },
            {
                title: 'Mentorship',
                href: '/admin/mentorship',
                icon: MessageCircle,
            },
            {
                title: 'Events',
                href: '/admin/events',
                icon: CalendarDays,
            },
        );
    }

    return items;
});
</script>

<template>
    <header
        class="sticky top-0 z-30 border-b border-white/10 bg-[#1d4ed8] text-white"
    >
        <div
            class="mx-auto flex h-14 w-full max-w-[1440px] items-center gap-6 px-4 md:px-6"
        >
            <div class="lg:hidden">
                <Sheet>
                    <SheetTrigger :as-child="true">
                        <Button
                            variant="ghost"
                            size="icon"
                            class="h-9 w-9 text-white/75 hover:bg-white/10 hover:text-white"
                        >
                            <Menu class="size-5" />
                        </Button>
                    </SheetTrigger>
                    <SheetContent side="left" class="w-[320px] p-6">
                        <SheetTitle class="sr-only">Navigation menu</SheetTitle>
                        <SheetHeader class="flex justify-start text-left">
                            <Link
                                :href="dashboardHref"
                                class="inline-flex items-center gap-3"
                            >
                                <AppLogo />
                            </Link>
                        </SheetHeader>

                        <nav class="mt-8 grid gap-1">
                            <Link
                                v-for="item in navItems"
                                :key="item.title"
                                :href="item.href"
                                class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium"
                                :class="
                                    isCurrentUrl(item.href)
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground'
                                "
                            >
                                <component :is="item.icon" class="size-4" />
                                {{ item.title }}
                            </Link>
                        </nav>
                    </SheetContent>
                </Sheet>
            </div>

            <Link
                :href="dashboardHref"
                class="flex shrink-0 items-center gap-2"
            >
                <AppLogo inverse />
            </Link>

            <nav class="hidden min-w-0 flex-1 items-center gap-1 lg:flex">
                <Link
                    v-for="item in navItems"
                    :key="item.title"
                    :href="item.href"
                    class="relative inline-flex h-14 items-center px-3 text-[13px] tracking-[0.01em] transition-colors"
                    :class="
                        isCurrentUrl(item.href)
                            ? 'font-medium text-white after:absolute after:inset-x-3 after:-bottom-px after:h-[2px] after:bg-white'
                            : 'font-normal text-white/65 hover:text-white'
                    "
                >
                    {{ item.title }}
                </Link>
            </nav>

            <div class="ml-auto flex items-center gap-1">
                <NotificationBell variant="header" />

                <DropdownMenu>
                    <DropdownMenuTrigger :as-child="true">
                        <Button
                            variant="ghost"
                            class="h-9 gap-1.5 rounded-full px-1.5 text-white hover:bg-white/10 hover:text-white"
                        >
                            <Avatar class="size-7 overflow-hidden rounded-full">
                                <AvatarImage
                                    v-if="auth.user.avatar"
                                    :src="auth.user.avatar"
                                    :alt="auth.user.name"
                                />
                                <AvatarFallback
                                    class="rounded-full bg-white/15 text-white"
                                >
                                    <UserRound class="size-4" />
                                </AvatarFallback>
                            </Avatar>
                            <ChevronDown
                                class="size-3.5 shrink-0 text-white/65"
                            />
                            <span class="sr-only">{{ auth.user.name }}</span>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-56">
                        <UserMenuContent :user="auth.user" />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    </header>
</template>
