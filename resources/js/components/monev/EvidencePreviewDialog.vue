<script lang="ts" setup>
import { ChevronLeft, ChevronRight, Download, FileText } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { PreviewMediaItem } from '@/types/monev';

const props = withDefaults(
    defineProps<{
        open: boolean;
        items: PreviewMediaItem[];
        initialIndex?: number;
    }>(),
    {
        initialIndex: 0,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const currentIndex = ref(0);

watch(
    () => [props.open, props.initialIndex, props.items.length] as const,
    ([isOpen, startIndex, total]) => {
        if (!isOpen) {
            return;
        }

        const safeMax = Math.max(0, total - 1);
        currentIndex.value = Math.min(Math.max(0, startIndex), safeMax);
    },
    { immediate: true },
);

const currentItem = computed<PreviewMediaItem | null>(
    () => props.items[currentIndex.value] ?? null,
);

const hasMultiple = computed(() => props.items.length > 1);

function goPrev(): void {
    if (props.items.length <= 1) {
        return;
    }

    currentIndex.value =
        (currentIndex.value - 1 + props.items.length) % props.items.length;
}

function goNext(): void {
    if (props.items.length <= 1) {
        return;
    }

    currentIndex.value = (currentIndex.value + 1) % props.items.length;
}

function onKeyDown(event: KeyboardEvent): void {
    if (!props.open) {
        return;
    }

    if (event.key === 'ArrowLeft') {
        event.preventDefault();
        goPrev();
    } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        goNext();
    }
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            window.addEventListener('keydown', onKeyDown);
        } else {
            window.removeEventListener('keydown', onKeyDown);
        }
    },
);

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeyDown);
});

function formatBytes(bytes?: number): string {
    if (!bytes || bytes <= 0) {
        return '';
    }

    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[92vh] overflow-hidden p-0 sm:max-w-4xl">
            <DialogHeader class="border-b border-border px-6 py-4 pr-12">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <DialogTitle class="truncate text-base">
                            {{ currentItem?.file_name ?? 'Pratinjau Lampiran' }}
                        </DialogTitle>
                        <DialogDescription class="mt-0.5 text-xs">
                            <span v-if="items.length > 0">
                                Lampiran {{ currentIndex + 1 }} dari
                                {{ items.length }}
                            </span>
                            <span v-if="formatBytes(currentItem?.file_size)">
                                &middot;
                                {{ formatBytes(currentItem?.file_size) }}
                            </span>
                        </DialogDescription>
                    </div>

                    <a
                        v-if="currentItem?.download_url"
                        :download="currentItem.file_name"
                        :href="currentItem.download_url"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-md border border-input bg-background px-3 py-1.5 text-xs font-medium shadow-xs transition hover:bg-accent"
                    >
                        <Download class="size-3.5" />
                        Unduh
                    </a>
                </div>
            </DialogHeader>

            <div
                class="relative flex min-h-[52vh] items-center justify-center bg-muted/30 p-4"
            >
                <template v-if="currentItem">
                    <img
                        v-if="currentItem.is_image"
                        :alt="currentItem.file_name"
                        :src="currentItem.preview_url"
                        class="max-h-[68vh] w-auto max-w-full rounded-md object-contain shadow-sm"
                    />
                    <iframe
                        v-else-if="currentItem.is_pdf"
                        :src="currentItem.preview_url"
                        :title="currentItem.file_name"
                        class="h-[68vh] w-full rounded-md border border-border bg-white"
                    />
                    <div
                        v-else
                        class="flex flex-col items-center gap-3 py-12 text-center"
                    >
                        <FileText class="size-12 text-muted-foreground" />
                        <p class="text-sm font-medium">
                            {{ currentItem.file_name }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Pratinjau langsung tidak tersedia untuk format ini.
                        </p>
                        <Button
                            v-if="currentItem.download_url"
                            as-child
                            size="sm"
                            variant="outline"
                        >
                            <a
                                :download="currentItem.file_name"
                                :href="currentItem.download_url"
                            >
                                <Download class="mr-1.5 size-4" />
                                Unduh File
                            </a>
                        </Button>
                    </div>
                </template>

                <Button
                    v-if="hasMultiple"
                    aria-label="Lampiran sebelumnya"
                    class="absolute top-1/2 left-3 -translate-y-1/2 rounded-full bg-background/90 shadow-md"
                    size="icon"
                    type="button"
                    variant="outline"
                    @click="goPrev"
                >
                    <ChevronLeft class="size-5" />
                </Button>
                <Button
                    v-if="hasMultiple"
                    aria-label="Lampiran berikutnya"
                    class="absolute top-1/2 right-3 -translate-y-1/2 rounded-full bg-background/90 shadow-md"
                    size="icon"
                    type="button"
                    variant="outline"
                    @click="goNext"
                >
                    <ChevronRight class="size-5" />
                </Button>
            </div>

            <div
                v-if="hasMultiple"
                class="flex items-center gap-2 overflow-x-auto border-t border-border bg-background px-4 py-3"
            >
                <button
                    v-for="(item, idx) in items"
                    :key="item.key"
                    :class="[
                        'flex h-14 w-16 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted transition',
                        idx === currentIndex
                            ? 'border-primary ring-2 ring-primary/40'
                            : 'border-border opacity-70 hover:opacity-100',
                    ]"
                    type="button"
                    @click="currentIndex = idx"
                >
                    <img
                        v-if="item.is_image"
                        :alt="item.file_name"
                        :src="item.preview_url"
                        class="h-full w-full object-cover"
                    />
                    <FileText v-else class="size-5 text-muted-foreground" />
                </button>
            </div>
        </DialogContent>
    </Dialog>
</template>
