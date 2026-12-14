<script lang="ts" setup>
import { Loader2Icon, SearchIcon, XIcon } from '@lucide/vue';
import { ref } from 'vue';
import { Input } from '@/components/ui/input';
import { DEFAULT_SEARCH_MAX_LENGTH } from '@/composables/useSearchHandler';

withDefaults(
    defineProps<{
        placeholder?: string;
        autofocus?: boolean;
        maxlength?: number;
        loading?: boolean;
        clearLabel?: string;
    }>(),
    {
        placeholder: 'Search…',
        autofocus: false,
        maxlength: DEFAULT_SEARCH_MAX_LENGTH,
        loading: false,
        clearLabel: 'Clear search',
    },
);

const emit = defineEmits<{
    submit: [];
    clear: [];
}>();

const model = defineModel<string>({ default: '' });
const wrapperRef = ref<HTMLElement | null>(null);

function handleClear(): void {
    model.value = '';
    emit('clear');
}

defineExpose({
    focus: (): void => {
        wrapperRef.value?.querySelector('input')?.focus();
    },
});
</script>

<template>
    <div ref="wrapperRef" class="relative">
        <Loader2Icon
            v-if="loading"
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 animate-spin text-muted-foreground"
        />
        <SearchIcon
            v-else
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
        />
        <Input
            v-model="model"
            :autofocus="autofocus"
            :class="model ? 'pr-8' : ''"
            :maxlength="maxlength"
            :placeholder="placeholder"
            class="pl-9"
            @keydown.enter.prevent="emit('submit')"
        />
        <button
            v-if="model"
            :aria-label="clearLabel"
            class="absolute top-1/2 right-2.5 -translate-y-1/2 text-muted-foreground transition-colors hover:text-foreground"
            type="button"
            @click="handleClear"
        >
            <XIcon class="size-4" />
        </button>
    </div>
</template>
