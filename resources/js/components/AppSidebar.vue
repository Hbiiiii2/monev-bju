<script lang="ts" setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavCollapsible from '@/components/NavCollapsible.vue';
import NavMain from '@/components/NavMain.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import {
    enrichWithCounts,
    getManagementNavItems,
    mainNavItems,
} from '@/lib/navigation';
import { dashboard } from '@/routes';

const page = usePage();
const navCounts = computed(() => page.props.navCounts ?? {});
const currentUser = computed(() => page.props.auth?.user);
const userRole = computed(() => currentUser.value?.role);
const contextSubtitle = computed(() => {
    const user = currentUser.value;

    if (!user) {
        return '';
    }

    if (user.organization_names && user.organization_names.length > 0) {
        return user.organization_names.join(', ');
    }

    if (user.internship_partner_name) {
        return user.internship_partner_name;
    }

    return user.campus_name ?? 'Lintas Kampus';
});

const enrichedMainItems = computed(() =>
    mainNavItems.map((item) => ({
        ...item,
        count:
            typeof item.href === 'string'
                ? navCounts.value[item.href]
                : undefined,
    })),
);

const enrichedNavItems = computed(() =>
    enrichWithCounts(getManagementNavItems(userRole.value), navCounts.value),
);
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child size="lg">
                        <Link
                            :href="dashboard()"
                            class="group-data-[collapsible=icon]:w-full!"
                        >
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>
        <SidebarContent>
            <NavMain :items="enrichedMainItems" />

            <div class="mx-5 border-t border-border/60" />

            <SidebarGroup class="px-4 py-1.5">
                <SidebarMenu class="gap-3.5">
                    <NavCollapsible
                        v-for="item in enrichedNavItems"
                        :key="`${userRole ?? 'guest'}-${item.title}`"
                        :item="item"
                    />
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>
        <SidebarFooter
            v-if="currentUser"
            class="border-t border-border/60 p-3 group-data-[collapsible=icon]:hidden"
        >
            <div class="rounded-xl bg-muted/60 px-3 py-2.5 text-xs">
                <p
                    class="text-[10px] font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    {{ currentUser.role_label ?? currentUser.role }}
                </p>
                <p class="mt-0.5 truncate font-medium text-foreground">
                    {{ contextSubtitle }}
                </p>
                <p
                    v-if="currentUser.organization_term"
                    class="mt-0.5 truncate text-[11px] text-muted-foreground"
                >
                    Masa Jabatan: {{ currentUser.organization_term }}
                </p>
            </div>
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
