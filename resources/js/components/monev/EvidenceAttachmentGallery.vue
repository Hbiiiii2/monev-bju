<script lang="ts" setup>
import { Download, Eye, FileText } from '@lucide/vue';
import { computed, ref } from 'vue';
import EvidencePreviewDialog from '@/components/monev/EvidencePreviewDialog.vue';
import type { EvidenceAttachmentItem, PreviewMediaItem } from '@/types/monev';

const props = withDefaults(
    defineProps<{
        attachments: EvidenceAttachmentItem[];
        label?: string;
        compact?: boolean;
    }>(),
    {
        label: '',
        compact: false,
    },
);

const previewOpen = ref(false);
const previewIndex = ref(0);

const previewItems = computed<PreviewMediaItem[]>(() =>
    props.attachments.map((att) => ({
        key: `att-${att.id}`,
        file_name: att.file_name,
        mime_type: att.mime_type,
        file_size: att.file_size,
        is_image: att.is_image,
        is_pdf: att.mime_type === 'application/pdf',
        preview_url: `${att.url}?inline=1`,
        download_url: att.url,
    })),
);

function openPreview(index: number): void {
    previewIndex.value = index;
    previewOpen.value = true;
}
</script>

<template>
    <div v-if="attachments.length > 0" class="space-y-2">
        <p v-if="label" class="text-xs font-medium text-muted-foreground">
            {{ label }} ({{ attachments.length }})
        </p>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div
                v-for="(att, idx) in attachments"
                :key="att.id"
                class="group relative overflow-hidden rounded-lg border border-border bg-muted/20 p-2 text-xs transition hover:border-primary"
            >
                <button
                    class="block w-full text-left focus:outline-none"
                    type="button"
                    @click="openPreview(idx)"
                >
                    <div
                        :class="[
                            'relative mb-1.5 flex items-center justify-center overflow-hidden rounded bg-muted',
                            compact ? 'h-20' : 'h-28',
                        ]"
                    >
                        <img
                            v-if="att.is_image"
                            :alt="att.file_name"
                            :src="`${att.url}?inline=1`"
                            class="h-full w-full object-cover transition-transform group-hover:scale-105"
                        />
                        <FileText v-else class="size-6 text-muted-foreground" />
                        <span
                            class="absolute inset-0 flex items-center justify-center bg-black/35 text-white opacity-0 transition group-hover:opacity-100"
                        >
                            <Eye class="size-5" />
                        </span>
                    </div>
                </button>

                <div class="flex items-center justify-between gap-1">
                    <button
                        class="min-w-0 flex-1 truncate text-left font-medium group-hover:text-primary"
                        :title="att.file_name"
                        type="button"
                        @click="openPreview(idx)"
                    >
                        {{ att.file_name }}
                    </button>
                    <a
                        :download="att.file_name"
                        :href="att.url"
                        aria-label="Unduh lampiran"
                        class="inline-flex size-6 shrink-0 items-center justify-center rounded text-muted-foreground hover:bg-accent hover:text-primary"
                        @click.stop
                    >
                        <Download class="size-3.5" />
                    </a>
                </div>
            </div>
        </div>

        <EvidencePreviewDialog
            v-model:open="previewOpen"
            :initial-index="previewIndex"
            :items="previewItems"
        />
    </div>
</template>
