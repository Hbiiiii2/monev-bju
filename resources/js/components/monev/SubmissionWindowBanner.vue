<script lang="ts" setup>
import { Lock } from '@lucide/vue';

defineProps<{
    message: string;
}>();
</script>

<template>
    <div
        class="mx-4 flex items-start gap-3 rounded-xl border border-amber-500/40 bg-amber-500/10 p-4 text-sm text-amber-900 md:mx-6 dark:text-amber-200"
        role="alert"
    >
        <Lock
            class="mt-0.5 size-4.5 shrink-0 text-amber-600 dark:text-amber-400"
        />
        <div class="space-y-0.5">
            <p class="font-semibold">Periode Pengisian Ditutup / Berakhir</p>
            <p class="text-xs leading-relaxed opacity-90">
                {{ message }}
            </p>
        </div>
    </div>
</template>
