<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BriefcaseBusiness,
    CalendarDays,
    ChartNoAxesColumn,
    ChevronDown,
    LayoutGrid,
    Menu,
    MessageCircle,
    Trophy,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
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
import { getInitials } from '@/composables/useInitials';
import { dashboard } from '@/routes';
import type { BreadcrumbItem, NavItem } from '@/types';
import type { User } from '@/types/auth';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const auth = computed(() => page.props.auth);
const user = computed(() => page.props.auth.user as User);
const { isCurrentUrl } = useCurrentUrl();
const roleLabel = computed(
    () => user.value.role.charAt(0).toUpperCase() + user.value.role.slice(1),
);

const navItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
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
                title: 'Admin analytics',
                href: '/admin/dashboard',
                icon: ChartNoAxesColumn,
            },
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
        class="sticky top-0 z-30 border-b border-[#174ea6] bg-[#1d4ed8] text-white"
    >
        <div
            class="mx-auto flex h-16 w-full max-w-[1440px] items-center gap-4 px-4 md:px-6"
        >
            <div class="lg:hidden">
                <Sheet>
                    <SheetTrigger :as-child="true">
                        <Button
                            variant="ghost"
                            size="icon"
                            class="h-9 w-9 text-white hover:bg-white/8 hover:text-white"
                        >
                            <Menu class="size-5" />
                        </Button>
                    </SheetTrigger>
                    <SheetContent side="left" class="w-[320px] p-6">
                        <SheetTitle class="sr-only">Navigation menu</SheetTitle>
                        <SheetHeader class="flex justify-start text-left">
                            <Link
                                :href="dashboard()"
                                class="inline-flex items-center gap-3"
                            >
                                <span class="text-sm font-semibold">
                                    MMU Connect
                                </span>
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

            <Link :href="dashboard()" class="flex items-center gap-2">
                <AppLogo inverse />
            </Link>

            <nav class="hidden min-w-0 flex-1 items-center gap-1 lg:flex">
                <Link
                    v-for="item in navItems"
                    :key="item.title"
                    :href="item.href"
                    class="inline-flex h-9 items-center gap-2 rounded-md px-3 text-sm font-medium"
                    :class="
                        isCurrentUrl(item.href)
                            ? 'bg-[#dc2626] text-white'
                            : 'text-white/75 hover:bg-white/8 hover:text-white'
                    "
                >
                    <component :is="item.icon" class="size-4" />
                    <span>{{ item.title }}</span>
                </Link>
            </nav>

            <DropdownMenu>
                <DropdownMenuTrigger :as-child="true">
                    <Button
                        variant="ghost"
                        class="h-11 min-w-0 gap-2 rounded-md px-2 text-white focus-within:ring-2 focus-within:ring-white/60 hover:bg-white/8 hover:text-white"
                    >
                        <Avatar class="size-8 overflow-hidden rounded-full">
                            <AvatarImage
                                v-if="auth.user.avatar"
                                :src="auth.user.avatar"
                                :alt="auth.user.name"
                            />
                            <AvatarFallback
                                class="rounded-lg bg-white/12 font-semibold text-white"
                            >
                                {{ getInitials(auth.user?.name) }}
                            </AvatarFallback>
                        </Avatar>
                        <span
                            class="hidden max-w-36 min-w-0 text-left leading-tight md:block"
                        >
                            <span
                                class="block truncate text-sm font-medium text-white"
                            >
                                {{ auth.user.name }}
                            </span>
                            <span
                                class="block truncate text-xs font-normal text-white/65"
                            >
                                {{ roleLabel }}
                            </span>
                        </span>
                        <ChevronDown
                            class="hidden size-4 shrink-0 text-white/65 md:block"
                        />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-56">
                    <UserMenuContent :user="auth.user" />
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <div
            v-if="props.breadcrumbs.length > 1"
            class="border-t border-white/10"
        >
            <div
                class="mx-auto flex h-11 w-full max-w-[1440px] items-center px-4 text-white/70 md:px-6"
            >
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </div>
        </div>
    </header>
</template>
