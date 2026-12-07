<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BookOpen,
    FolderGit2,
    LayoutGrid,
    Calendar,
    PlusCircle,
    ImagePlus,
    ShoppingBag,
    Star,
    Package,
    Ticket,
    Bell,
} from '@lucide/vue';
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
import { index as adminBookingsIndex } from '@/routes/admin/bookings';
import {
    index as adminEventsIndex,
    create as adminEventsCreate,
} from '@/routes/admin/events';
import { index as adminGalleryIndex } from '@/routes/admin/gallery';
import { index as adminMerchandiseIndex } from '@/routes/admin/merchandise';
import { index as adminOrdersIndex } from '@/routes/admin/orders';
import { edit as adminNotificationsEdit } from '@/routes/admin/notifications';
import { index as adminReviewsIndex } from '@/routes/admin/reviews';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Manage Events',
        href: adminEventsIndex.url(),
        icon: Calendar,
    },
    {
        title: 'Create Event',
        href: adminEventsCreate.url(),
        icon: PlusCircle,
    },
    {
        title: 'Event Bookings',
        href: adminBookingsIndex.url(),
        icon: Ticket,
    },
    {
        title: 'Manage Gallery',
        href: adminGalleryIndex.url(),
        icon: ImagePlus,
    },
    {
        title: 'Merchandise',
        href: adminMerchandiseIndex.url(),
        icon: ShoppingBag,
    },
    {
        title: 'Merch Orders',
        href: adminOrdersIndex.url(),
        icon: Package,
    },
    {
        title: 'Reviews',
        href: adminReviewsIndex.url(),
        icon: Star,
    },
    {
        title: 'Notification Emails',
        href: adminNotificationsEdit.url(),
        icon: Bell,
    },
];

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
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
