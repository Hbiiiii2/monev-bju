<script lang="ts" setup>
import { Check, ChevronDown } from '@lucide/vue';
import { onClickOutside } from '@vueuse/core';
import { computed, nextTick, ref, watch } from 'vue';
import SearchInput from '@/components/SearchInput.vue';
import { useClientSearch } from '@/composables/useSearchHandler';
import { cn } from '@/lib/utils';

export interface SearchableSelectOption {
    value: string;
    label: string;
    searchText?: string;
    description?: string;
}

const props = withDefaults(
    defineProps<{
        modelValue: string;
        options: SearchableSelectOption[];
        pinnedOption?: SearchableSelectOption;
        triggerId?: string;
        placeholder?: string;
        searchPlaceholder?: string;
        emptyText?: string;
        maxVisible?: number;
        disabled?: boolean;
    }>(),
    {
        pinnedOption: undefined,
        triggerId: undefined,
        placeholder: 'Pilih opsi...',
        searchPlaceholder: 'Cari...',
        emptyText: 'Tidak ada hasil yang cocok.',
        maxVisible: 100,
        disabled: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const rootRef = ref<HTMLElement | null>(null);
const triggerRef = ref<HTMLButtonElement | null>(null);
const searchInputRef = ref<InstanceType<typeof SearchInput> | null>(null);
const isOpen = ref(false);
const highlightedIndex = ref(-1);

const {
    query: searchQuery,
    debouncedQuery,
    clear: clearSearch,
} = useClientSearch({ debounceMs: 150 });

const selectedOption = computed<SearchableSelectOption | undefined>(() => {
    if (
        props.pinnedOption !== undefined &&
        props.pinnedOption.value === props.modelValue
    ) {
        return props.pinnedOption;
    }

    return props.options.find((opt) => opt.value === props.modelValue);
});

const filteredOptions = computed<SearchableSelectOption[]>(() => {
    const raw = debouncedQuery.value;

    if (!raw) {
        return props.options;
    }

    const tokens = raw.split(' ').filter(Boolean);

    return props.options.filter((opt) => {
        const haystack = (opt.searchText ?? opt.label).toLowerCase();

        return tokens.every((token) => haystack.includes(token));
    });
});

const visibleOptions = computed<SearchableSelectOption[]>(() =>
    filteredOptions.value.slice(0, props.maxVisible),
);

const navigableOptions = computed<SearchableSelectOption[]>(() =>
    props.pinnedOption !== undefined
        ? [props.pinnedOption, ...visibleOptions.value]
        : visibleOptions.value,
);

watch(visibleOptions, () => {
    if (visibleOptions.value.length === 0) {
        highlightedIndex.value = props.pinnedOption ? 0 : -1;

        return;
    }

    if (debouncedQuery.value !== '') {
        highlightedIndex.value = props.pinnedOption ? 1 : 0;

        return;
    }

    highlightedIndex.value = 0;
});

function open(): void {
    if (props.disabled || isOpen.value) {
        return;
    }

    isOpen.value = true;
    clearSearch();

    const currentIdx = navigableOptions.value.findIndex(
        (opt) => opt.value === props.modelValue,
    );
    highlightedIndex.value =
        currentIdx >= 0
            ? currentIdx
            : navigableOptions.value.length > 0
              ? 0
              : -1;

    nextTick(() => {
        searchInputRef.value?.focus();
    });
}

function close(restoreFocus = false): void {
    if (!isOpen.value) {
        return;
    }

    isOpen.value = false;
    clearSearch();
    highlightedIndex.value = -1;

    if (restoreFocus) {
        nextTick(() => {
            triggerRef.value?.focus();
        });
    }
}

function toggle(): void {
    if (isOpen.value) {
        close();
    } else {
        open();
    }
}

function selectOption(value: string): void {
    emit('update:modelValue', value);
    close(true);
}

function moveHighlight(delta: number): void {
    const count = navigableOptions.value.length;

    if (count === 0) {
        return;
    }

    if (highlightedIndex.value < 0) {
        highlightedIndex.value = 0;

        return;
    }

    highlightedIndex.value = (highlightedIndex.value + delta + count) % count;
}

function selectHighlighted(): void {
    if (
        highlightedIndex.value < 0 ||
        highlightedIndex.value >= navigableOptions.value.length
    ) {
        return;
    }

    selectOption(navigableOptions.value[highlightedIndex.value].value);
}

onClickOutside(rootRef, () => close(false));
</script>

<template>
    <div ref="rootRef" class="relative w-full">
        <button
            :id="triggerId"
            ref="triggerRef"
            :aria-expanded="isOpen"
            :class="
                cn(
                    'flex h-11 w-full items-center justify-between gap-2 rounded-lg border border-input bg-white px-4 py-2.5 text-left text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-input/30 dark:hover:bg-input/50',
                )
            "
            :disabled="disabled"
            aria-haspopup="listbox"
            type="button"
            @click="toggle"
            @keydown.down.prevent="open()"
        >
            <span
                :class="
                    selectedOption ? 'text-foreground' : 'text-muted-foreground'
                "
                class="truncate"
            >
                {{ selectedOption ? selectedOption.label : placeholder }}
            </span>
            <ChevronDown
                :class="{ 'rotate-180': isOpen }"
                class="size-4 shrink-0 text-muted-foreground opacity-50 transition-transform"
            />
        </button>

        <div
            v-if="isOpen"
            class="absolute top-full right-0 left-0 z-50 mt-1 overflow-hidden rounded-md border border-border bg-popover text-popover-foreground shadow-md"
            role="listbox"
            @keydown.esc.stop.prevent="close(true)"
        >
            <div
                class="border-b border-border bg-popover p-2"
                @keydown.down.prevent="moveHighlight(1)"
                @keydown.up.prevent="moveHighlight(-1)"
            >
                <SearchInput
                    ref="searchInputRef"
                    v-model="searchQuery"
                    :placeholder="searchPlaceholder"
                    clear-label="Hapus pencarian"
                    @clear="clearSearch"
                    @submit="selectHighlighted"
                />
            </div>

            <div class="max-h-64 overflow-y-auto p-1">
                <template v-if="pinnedOption">
                    <button
                        :aria-selected="modelValue === pinnedOption.value"
                        :class="
                            cn(
                                'relative flex w-full cursor-default items-center justify-between gap-2 rounded-sm py-1.5 pr-2 pl-2 text-left text-sm outline-hidden select-none',
                                modelValue === pinnedOption.value
                                    ? 'bg-accent text-accent-foreground'
                                    : highlightedIndex === 0
                                      ? 'bg-muted/70 text-foreground'
                                      : 'hover:bg-accent/60 hover:text-accent-foreground',
                            )
                        "
                        role="option"
                        type="button"
                        @click="selectOption(pinnedOption.value)"
                        @mouseenter="highlightedIndex = 0"
                    >
                        <span class="truncate">{{ pinnedOption.label }}</span>
                        <Check
                            v-if="modelValue === pinnedOption.value"
                            class="size-4 shrink-0"
                        />
                    </button>
                    <div class="my-1 h-px bg-border" />
                </template>

                <p
                    v-if="visibleOptions.length === 0"
                    class="px-3 py-4 text-center text-xs text-muted-foreground"
                >
                    {{ emptyText }}
                </p>

                <button
                    v-for="(opt, idx) in visibleOptions"
                    :key="opt.value"
                    :aria-selected="modelValue === opt.value"
                    :class="
                        cn(
                            'relative flex w-full cursor-default items-center justify-between gap-2 rounded-sm py-1.5 pr-2 pl-2 text-left text-sm outline-hidden select-none',
                            modelValue === opt.value
                                ? 'bg-accent text-accent-foreground'
                                : highlightedIndex ===
                                    (pinnedOption ? idx + 1 : idx)
                                  ? 'bg-muted/70 text-foreground'
                                  : 'hover:bg-accent/60 hover:text-accent-foreground',
                        )
                    "
                    role="option"
                    type="button"
                    @click="selectOption(opt.value)"
                    @mouseenter="
                        highlightedIndex = pinnedOption ? idx + 1 : idx
                    "
                >
                    <span class="min-w-0 flex-1">
                        <span class="block truncate">{{ opt.label }}</span>
                        <span
                            v-if="opt.description"
                            class="block truncate text-xs text-muted-foreground"
                        >
                            {{ opt.description }}
                        </span>
                    </span>
                    <Check
                        v-if="modelValue === opt.value"
                        class="size-4 shrink-0"
                    />
                </button>

                <p
                    v-if="filteredOptions.length > maxVisible"
                    class="border-t border-border px-3 py-1.5 text-center text-xs text-muted-foreground"
                >
                    Menampilkan {{ maxVisible }} dari
                    {{ filteredOptions.length }} hasil — ketik kata kunci lebih
                    spesifik
                </p>
            </div>
        </div>
    </div>
</template>
