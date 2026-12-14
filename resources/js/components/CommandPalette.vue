<script lang="ts" setup>
import { router, usePage } from '@inertiajs/vue3';
import { CornerDownLeft, Search, XIcon } from '@lucide/vue';
import { useEventListener, useMagicKeys, whenever } from '@vueuse/core';
import { computed, nextTick, ref, watch } from 'vue';
import AppIcon from '@/components/AppIcon.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    flattenNavItems,
    getManagementNavItems,
    mainNavItems,
} from '@/lib/navigation';

const page = usePage();
const flat = computed(() => [
    ...mainNavItems,
    ...flattenNavItems(getManagementNavItems(page.props.auth?.user?.role)),
]);

const open = ref(false);
const query = ref('');
const activeIndex = ref(0);
const inputRef = ref<HTMLInputElement | null>(null);

const results = computed(() => {
    const q = query.value.trim().toLowerCase();

    if (!q) {
        return flat.value;
    }

    return flat.value.filter((item) => item.title.toLowerCase().includes(q));
});

watch(results, () => {
    activeIndex.value = 0;
});

watch(open, async (isOpen) => {
    if (isOpen) {
        query.value = '';
        activeIndex.value = 0;
        await nextTick();
        inputRef.value?.focus();
    }
});

const keys = useMagicKeys({
    passive: false,
    onEventFired(e) {
        if (e.key === 'k' && (e.metaKey || e.ctrlKey) && e.type === 'keydown') {
            e.preventDefault();
        }
    },
});

whenever(keys['Meta+k'], () => (open.value = !open.value));
whenever(keys['Ctrl+k'], () => (open.value = !open.value));

if (typeof window !== 'undefined') {
    useEventListener(window, 'open-command-palette', () => (open.value = true));
}

function move(delta: number) {
    const count = results.value.length;

    if (count === 0) {
        return;
    }

    activeIndex.value = (activeIndex.value + delta + count) % count;
}

function select(index = activeIndex.value) {
    const item = results.value[index];

    if (!item) {
        return;
    }

    const href = item.href;

    if (!href) {
        return;
    }

    open.value = false;
    nextTick(() => router.get(href));
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            :show-close-button="false"
            class="max-w-lg gap-0 overflow-hidden p-0"
        >
            <DialogTitle class="sr-only">Pencarian Cepat Menu</DialogTitle>
            <DialogDescription class="sr-only">
                Cari halaman atau modul MONEV Scholarship.
            </DialogDescription>

            <div class="flex items-center border-b border-border px-3">
                <Search class="mr-2 size-4 shrink-0 text-muted-foreground" />
                <input
                    ref="inputRef"
                    v-model="query"
                    class="h-11 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                    placeholder="Ketik nama menu atau halaman..."
                    type="text"
                    @keydown.down.prevent="move(1)"
                    @keydown.enter.prevent="select()"
                    @keydown.up.prevent="move(-1)"
                />
                <button
                    v-if="query"
                    aria-label="Hapus pencarian"
                    class="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                    type="button"
                    @click="query = ''"
                >
                    <XIcon class="size-4" />
                </button>
            </div>

            <div class="max-h-72 overflow-y-auto p-1.5">
                <p
                    v-if="results.length === 0"
                    class="px-3 py-6 text-center text-sm text-muted-foreground"
                >
                    Tidak ada hasil untuk "{{ query }}".
                </p>
                <button
                    v-for="(item, index) in results"
                    :key="String(item.href)"
                    :class="
                        index === activeIndex
                            ? 'bg-accent text-accent-foreground'
                            : 'text-foreground hover:bg-muted'
                    "
                    class="flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-left text-sm transition-colors"
                    type="button"
                    @click="select(index)"
                    @mouseenter="activeIndex = index"
                >
                    <AppIcon
                        v-if="item.icon"
                        :icon="item.icon"
                        class="size-4 text-muted-foreground"
                    />
                    <span class="flex-1 truncate">{{ item.title }}</span>
                    <CornerDownLeft
                        v-if="index === activeIndex"
                        class="size-3.5 text-muted-foreground"
                    />
                </button>
            </div>
        </DialogContent>
    </Dialog>
</template>
