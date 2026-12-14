<script lang="ts" setup>
import { Link, router } from '@inertiajs/vue3';
import { Bell, CheckCheck } from '@lucide/vue';
import NotificationController from '@/actions/App/Http/Controllers/NotificationController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { NotificationRow } from '@/types/monev';
import type { Paginator } from '@/types/resource';

defineProps<{
    notifications: Paginator<NotificationRow>;
    unreadCount: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Notifikasi', href: NotificationController.index().url },
        ],
    },
});

function markAsRead(id: string): void {
    router.post(
        NotificationController.markAsRead(id).url,
        {},
        { preserveScroll: true },
    );
}

function markAllAsRead(): void {
    router.post(
        NotificationController.markAllAsRead().url,
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <Card>
            <CardHeader
                class="flex flex-row items-center justify-between gap-3"
            >
                <div>
                    <CardTitle class="flex items-center gap-2">
                        <Bell class="size-5 text-primary" />
                        Pusat Notifikasi
                    </CardTitle>
                    <CardDescription>
                        {{ unreadCount }} notifikasi belum dibaca.
                    </CardDescription>
                </div>

                <Button
                    v-if="unreadCount > 0"
                    size="sm"
                    variant="outline"
                    @click="markAllAsRead"
                >
                    <CheckCheck class="size-4" /> Tandai Semua Dibaca
                </Button>
            </CardHeader>

            <CardContent class="space-y-3">
                <p
                    v-if="notifications.data.length === 0"
                    class="py-8 text-center text-sm text-muted-foreground"
                >
                    Belum ada notifikasi.
                </p>

                <div
                    v-for="item in notifications.data"
                    :key="item.id"
                    :class="
                        item.read_at
                            ? 'border-border bg-card'
                            : 'border-primary/40 bg-primary/5'
                    "
                    class="flex flex-col justify-between gap-3 rounded-xl border p-4 sm:flex-row sm:items-center"
                >
                    <div class="min-w-0 space-y-1">
                        <div class="flex items-center gap-2">
                            <p class="font-semibold">{{ item.title }}</p>
                            <Badge v-if="!item.read_at" variant="default">
                                Baru
                            </Badge>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ item.message }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ item.created_at }} ({{ item.created_at_human }})
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <Button
                            v-if="item.action_url"
                            as-child
                            size="sm"
                            variant="outline"
                        >
                            <Link :href="item.action_url">Buka</Link>
                        </Button>
                        <Button
                            v-if="!item.read_at"
                            size="sm"
                            variant="ghost"
                            @click="markAsRead(item.id)"
                        >
                            Tandai Dibaca
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
