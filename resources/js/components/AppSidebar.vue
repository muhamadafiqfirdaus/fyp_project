<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    BriefcaseBusiness,
    CalendarDays,
    FolderGit2,
    LayoutGrid,
    MessageCircle,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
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

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];

    const user = page.props.auth.user as User;

    if (user.role === 'admin') {
        items.push({
            title: 'User approvals',
            href: '/admin/user-approvals',
            icon: UserCheck,
        });
        items.push({
            title: 'Posting approvals',
            href: '/admin/posting-approvals',
            icon: BriefcaseBusiness,
        });
        items.push({
            title: 'Events',
            href: '/admin/events',
            icon: CalendarDays,
        });
    }

    if (user.role === 'employer' || user.role === 'alumni') {
        items.push({
            title: 'My postings',
            href:
                user.role === 'alumni'
                    ? '/alumni/postings'
                    : '/employer/postings',
            icon: BriefcaseBusiness,
        });
    }

    if (user.role === 'student' || user.role === 'alumni') {
        items.push({
            title: 'Jobs & internships',
            href: '/postings',
            icon: BriefcaseBusiness,
        });
        items.push({
            title: 'Alumni directory',
            href: '/alumni-directory',
            icon: Users,
        });
        items.push({
            title: 'Mentorship',
            href: '/mentorship',
            icon: MessageCircle,
        });
        items.push({
            title: 'Events',
            href: '/events',
            icon: CalendarDays,
        });
    }

    return items;
});

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
