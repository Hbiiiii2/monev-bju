<script lang="ts" setup>
import {
    Download,
    Eye,
    FileText,
    ImagePlus,
    RotateCcw,
    Trash2,
    Upload,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import EvidencePreviewDialog from '@/components/monev/EvidencePreviewDialog.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { EvidenceAttachmentItem, PreviewMediaItem } from '@/types/monev';

interface QueuedPreview {
    key: string;
    file: File;
    objectUrl: string | null;
    isImage: boolean;
    isPdf: boolean;
}

const props = withDefaults(
    defineProps<{
        label: string;
        hint?: string;
        multiple?: boolean;
        accept?: string;
        modelValue: File[];
        existing?: EvidenceAttachmentItem[];
        removedIds?: number[];
        error?: string;
        inputId?: string;
        maxSizeBytes?: number;
    }>(),
    {
        hint: 'Format JPG, PNG, WEBP, atau PDF (maks. 5 MB per file). Klik file untuk pratinjau.',
        multiple: true,
        accept: 'image/jpeg,image/png,image/webp,application/pdf',
        existing: () => [],
        removedIds: () => [],
        error: undefined,
        inputId: undefined,
        maxSizeBytes: 5 * 1024 * 1024,
    },
);

const emit = defineEmits<{
    'update:modelValue': [files: File[]];
    'update:removedIds': [ids: number[]];
}>();

const fileInputRef = ref<HTMLInputElement | null>(null);
const previews = ref<QueuedPreview[]>([]);
const previewOpen = ref(false);
const previewIndex = ref(0);

function revokeAllObjectUrls(): void {
    for (const item of previews.value) {
        if (item.objectUrl !== null) {
            URL.revokeObjectURL(item.objectUrl);
        }
    }
}

watch(
    () => props.modelValue,
    (files) => {
        revokeAllObjectUrls();
        previews.value = files.map((file, idx) => {
            const isImage = file.type.startsWith('image/');
            const isPdf = file.type === 'application/pdf';

            return {
                key: `${file.name}-${file.size}-${idx}`,
                file,
                objectUrl: isImage || isPdf ? URL.createObjectURL(file) : null,
                isImage,
                isPdf,
            };
        });
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    revokeAllObjectUrls();
});

const allPreviewItems = computed<PreviewMediaItem[]>(() => {
    const saved: PreviewMediaItem[] = props.existing.map((att) => ({
        key: `existing-${att.id}`,
        file_name: att.file_name,
        mime_type: att.mime_type,
        file_size: att.file_size,
        is_image: att.is_image,
        is_pdf: att.mime_type === 'application/pdf',
        preview_url: `${att.url}?inline=1`,
        download_url: att.url,
    }));

    const queued: PreviewMediaItem[] = previews.value.map((item) => ({
        key: `queued-${item.key}`,
        file_name: item.file.name,
        mime_type: item.file.type || null,
        file_size: item.file.size,
        is_image: item.isImage,
        is_pdf: item.isPdf,
        preview_url: item.objectUrl ?? '',
    }));

    return [...saved, ...queued];
});

function openExistingPreview(idx: number): void {
    previewIndex.value = idx;
    previewOpen.value = true;
}

function openQueuedPreview(idx: number): void {
    previewIndex.value = props.existing.length + idx;
    previewOpen.value = true;
}

function handleFilesSelected(event: Event): void {
    const input = event.target as HTMLInputElement;

    if (!input.files || input.files.length === 0) {
        return;
    }

    const picked = Array.from(input.files);
    const oversized = picked.filter((file) => file.size > props.maxSizeBytes);
    const valid = picked.filter((file) => file.size <= props.maxSizeBytes);

    if (oversized.length > 0) {
        const names = oversized
            .map((file) => `${file.name} (${formatBytes(file.size)})`)
            .join(', ');
        toast.error(
            `Ukuran file melebihi batas ${formatBytes(props.maxSizeBytes)}: ${names}`,
        );
    }

    if (valid.length > 0) {
        const next = props.multiple
            ? [...props.modelValue, ...valid]
            : valid.slice(0, 1);
        emit('update:modelValue', next);
    }

    input.value = '';
}

function removeQueuedFile(index: number): void {
    const next = [...props.modelValue];
    next.splice(index, 1);
    emit('update:modelValue', next);
}

function isMarkedRemoved(attachmentId: number): boolean {
    return props.removedIds.includes(attachmentId);
}

function toggleRemoveExisting(attachmentId: number): void {
    const current = [...props.removedIds];
    const index = current.indexOf(attachmentId);

    if (index === -1) {
        current.push(attachmentId);
    } else {
        current.splice(index, 1);
    }

    emit('update:removedIds', current);
}

function formatBytes(bytes: number): string {
    if (bytes <= 0) {
        return '0 KB';
    }

    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}
</script>

<template>
    <div class="space-y-2">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <Label :for="inputId">{{ label }}</Label>
            <span class="text-xs text-muted-foreground">
                {{ multiple ? 'Bisa lebih dari 1 file' : 'Single file' }}
            </span>
        </div>

        <div
            class="rounded-lg border border-dashed border-input bg-white p-3 dark:bg-input/30"
        >
            <input
                :id="inputId"
                ref="fileInputRef"
                :accept="accept"
                :multiple="multiple"
                class="sr-only"
                type="file"
                @change="handleFilesSelected"
            />

            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs text-muted-foreground">
                    {{ hint }}
                </p>
                <Button
                    size="sm"
                    type="button"
                    variant="outline"
                    @click="fileInputRef?.click()"
                >
                    <ImagePlus v-if="multiple" class="mr-1.5 size-4" />
                    <Upload v-else class="mr-1.5 size-4" />
                    Pilih {{ multiple ? 'Gambar / File' : 'File' }}
                </Button>
            </div>

            <div
                v-if="existing.length > 0"
                class="mt-3 space-y-1.5 border-t border-border pt-2.5"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    File Tersimpan ({{ existing.length }})
                </p>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <div
                        v-for="(att, idx) in existing"
                        :key="att.id"
                        :class="[
                            'group relative flex flex-col justify-between overflow-hidden rounded-md border border-border bg-muted/20 p-2 text-xs transition',
                            isMarkedRemoved(att.id)
                                ? 'opacity-45 ring-1 ring-destructive/50'
                                : 'hover:border-primary',
                        ]"
                    >
                        <button
                            class="relative mb-1.5 flex h-20 w-full items-center justify-center overflow-hidden rounded bg-muted focus:outline-none"
                            type="button"
                            @click="openExistingPreview(idx)"
                        >
                            <img
                                v-if="att.is_image"
                                :alt="att.file_name"
                                :src="`${att.url}?inline=1`"
                                class="h-full w-full object-cover"
                            />
                            <FileText
                                v-else
                                class="size-7 text-muted-foreground"
                            />
                            <span
                                class="absolute inset-0 flex items-center justify-center bg-black/35 text-white opacity-0 transition group-hover:opacity-100"
                            >
                                <Eye class="size-4" />
                            </span>
                        </button>
                        <div class="flex items-center justify-between gap-1">
                            <button
                                class="min-w-0 flex-1 truncate text-left font-medium text-primary hover:underline"
                                :title="att.file_name"
                                type="button"
                                @click="openExistingPreview(idx)"
                            >
                                {{ att.file_name }}
                            </button>
                            <a
                                :download="att.file_name"
                                :href="att.url"
                                aria-label="Unduh file"
                                class="inline-flex size-6 shrink-0 items-center justify-center rounded text-muted-foreground hover:bg-accent hover:text-primary"
                                @click.stop
                            >
                                <Download class="size-3.5" />
                            </a>
                            <Button
                                :aria-label="
                                    isMarkedRemoved(att.id)
                                        ? 'Batalkan hapus'
                                        : 'Hapus lampiran'
                                "
                                class="size-6 shrink-0"
                                size="icon-sm"
                                type="button"
                                variant="ghost"
                                @click.stop="toggleRemoveExisting(att.id)"
                            >
                                <RotateCcw
                                    v-if="isMarkedRemoved(att.id)"
                                    class="size-3.5"
                                />
                                <Trash2
                                    v-else
                                    class="size-3.5 text-destructive"
                                />
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-if="previews.length > 0"
                class="mt-3 space-y-1.5 border-t border-border pt-2.5"
            >
                <p class="text-xs font-medium text-primary">
                    Siap Diunggah ({{ previews.length }})
                </p>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <div
                        v-for="(item, idx) in previews"
                        :key="item.key"
                        class="group relative flex flex-col justify-between overflow-hidden rounded-md border border-primary/30 bg-primary/5 p-2 text-xs transition hover:border-primary"
                    >
                        <button
                            class="relative mb-1.5 flex h-20 w-full items-center justify-center overflow-hidden rounded bg-muted focus:outline-none"
                            type="button"
                            @click="openQueuedPreview(idx)"
                        >
                            <img
                                v-if="item.isImage && item.objectUrl"
                                :alt="item.file.name"
                                :src="item.objectUrl"
                                class="h-full w-full object-cover"
                            />
                            <FileText
                                v-else
                                class="size-7 text-muted-foreground"
                            />
                            <span
                                class="absolute inset-0 flex items-center justify-center bg-black/35 text-white opacity-0 transition group-hover:opacity-100"
                            >
                                <Eye class="size-4" />
                            </span>
                        </button>
                        <div class="flex items-center justify-between gap-1">
                            <button
                                class="min-w-0 flex-1 truncate text-left hover:underline"
                                :title="item.file.name"
                                type="button"
                                @click="openQueuedPreview(idx)"
                            >
                                {{ item.file.name }} ({{
                                    formatBytes(item.file.size)
                                }})
                            </button>
                            <Button
                                aria-label="Batalkan file"
                                class="size-6 shrink-0"
                                size="icon-sm"
                                type="button"
                                variant="ghost"
                                @click.stop="removeQueuedFile(idx)"
                            >
                                <Trash2 class="size-3.5 text-destructive" />
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <p v-if="error" class="text-xs text-destructive">
            {{ error }}
        </p>

        <EvidencePreviewDialog
            v-model:open="previewOpen"
            :initial-index="previewIndex"
            :items="allPreviewItems"
        />
    </div>
</template>
