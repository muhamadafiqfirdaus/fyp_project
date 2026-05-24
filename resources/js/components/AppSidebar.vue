<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BriefcaseBusiness,
    CalendarDays,
    LayoutGrid,
    MessageCircle,
    Trophy,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';
import type { User } from '@/types/auth';

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const dashboardHref = computed(() =>
    user.value.role === 'admin' ? '/admin/dashboard' : dashboard(),
);

const coreNavItems = computed<NavItem[]>(() => [
    {
        title: 'Dashboard',
        href: dashboardHref.value,
        icon: LayoutGrid,
    },
]);

const engagementNavItems = computed<NavItem[]>(() => {
    if (user.value.role !== 'student' && user.value.role !== 'alumni') {
        return [];
    }

    const items: NavItem[] = [];

    if (user.value.role === 'alumni') {
        items.push({
            title: 'Engagement',
            href: '/alumni/engagement',
            icon: Trophy,
        });
    }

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

    return items;
});

const managementNavItems = computed<NavItem[]>(() => {
    if (user.value.role === 'employer' || user.value.role === 'alumni') {
        return [
            {
                title: 'My postings',
                href:
                    user.value.role === 'alumni'
                        ? '/alumni/postings'
                        : '/employer/postings',
                icon: BriefcaseBusiness,
            },
        ];
    }

    return [];
});

const adminNavItems = computed<NavItem[]>(() => {
    if (user.value.role !== 'admin') {
        return [];
    }

    return [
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
    ];
});
</script>

<template>
    <Sidebar
        collapsible="icon"
        variant="inset"
        class="border-r border-sidebar-border bg-sidebar"
    >
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboardHref">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="coreNavItems" label="Core" />
            <NavMain
                v-if="engagementNavItems.length > 0"
                :items="engagementNavItems"
                label="Engagement"
            />
            <NavMain
                v-if="managementNavItems.length > 0"
                :items="managementNavItems"
                label="Management"
            />
            <NavMain
                v-if="adminNavItems.length > 0"
                :items="adminNavItems"
                label="Admin"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
