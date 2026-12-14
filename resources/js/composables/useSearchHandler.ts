import type { ComputedRef, Ref } from 'vue';
import { computed, onBeforeUnmount, readonly, ref, watch } from 'vue';

export const DEFAULT_SEARCH_MAX_LENGTH = 100;
export const DEFAULT_SERVER_DEBOUNCE_MS = 450;
export const DEFAULT_SERVER_MIN_LENGTH = 2;
export const DEFAULT_CLIENT_DEBOUNCE_MS = 150;

export interface SearchCancelToken {
    cancel: () => void;
}

export interface ServerSearchVisitHooks {
    onCancelToken: (token: SearchCancelToken) => void;
    onStart: () => void;
    onFinish: () => void;
}

export interface UseServerSearchOptions {
    initialValue?: string;
    debounceMs?: number;
    minLength?: number;
    maxLength?: number;
    enabled?: () => boolean;
    onSearch: (query: string, hooks: ServerSearchVisitHooks) => void;
}

export interface UseServerSearchReturn {
    query: Ref<string>;
    isSearching: Readonly<Ref<boolean>>;
    isTooShort: ComputedRef<boolean>;
    flush: () => void;
    clear: () => void;
    syncFromServer: (value: string) => void;
    cancel: () => void;
}

export interface UseClientSearchOptions {
    initialValue?: string;
    debounceMs?: number;
    maxLength?: number;
}

export interface UseClientSearchReturn {
    query: Ref<string>;
    debouncedQuery: Readonly<Ref<string>>;
    clear: () => void;
}

export function normalizeSearchQuery(
    value: string,
    maxLength = DEFAULT_SEARCH_MAX_LENGTH,
): string {
    return value.trim().replace(/\s+/g, ' ').slice(0, maxLength);
}

/**
 * Shared server-search handler:
 * - Debounces typing (default 450 ms) and caps input length
 * - Skips single-character noise unless explicitly submitted (Enter)
 * - Deduplicates identical normalized queries (e.g. trailing whitespace)
 * - Cancels in-flight Inertia visits when superseded or unmounted
 * - Clears immediately with zero debounce delay when emptied
 */
export function useServerSearch(
    options: UseServerSearchOptions,
): UseServerSearchReturn {
    const debounceMs = options.debounceMs ?? DEFAULT_SERVER_DEBOUNCE_MS;
    const minLength = options.minLength ?? DEFAULT_SERVER_MIN_LENGTH;
    const maxLength = options.maxLength ?? DEFAULT_SEARCH_MAX_LENGTH;

    const query = ref(options.initialValue ?? '');
    const isSearching = ref(false);
    let lastDispatched = normalizeSearchQuery(query.value, maxLength);
    let timer: ReturnType<typeof setTimeout> | undefined;
    let activeCancelToken: SearchCancelToken | null = null;

    const isTooShort = computed<boolean>(() => {
        const normalized = normalizeSearchQuery(query.value, maxLength);

        return normalized.length > 0 && normalized.length < minLength;
    });

    function clearTimer(): void {
        if (timer !== undefined) {
            clearTimeout(timer);
            timer = undefined;
        }
    }

    function cancelPending(): void {
        clearTimer();

        if (activeCancelToken !== null) {
            activeCancelToken.cancel();
            activeCancelToken = null;
        }

        isSearching.value = false;
    }

    function dispatch(force = false): void {
        if (options.enabled && !options.enabled()) {
            return;
        }

        const normalized = normalizeSearchQuery(query.value, maxLength);

        if (!force && normalized.length > 0 && normalized.length < minLength) {
            return;
        }

        if (normalized === lastDispatched) {
            return;
        }

        if (activeCancelToken !== null) {
            activeCancelToken.cancel();
            activeCancelToken = null;
        }

        lastDispatched = normalized;

        options.onSearch(normalized, {
            onCancelToken: (token: SearchCancelToken) => {
                activeCancelToken = token;
            },
            onStart: () => {
                isSearching.value = true;
            },
            onFinish: () => {
                activeCancelToken = null;
                isSearching.value = false;
            },
        });
    }

    watch(query, (rawValue) => {
        clearTimer();

        if (options.enabled && !options.enabled()) {
            return;
        }

        const normalized = normalizeSearchQuery(rawValue, maxLength);

        if (normalized === '') {
            if (lastDispatched !== '') {
                dispatch(false);
            }

            return;
        }

        if (normalized.length < minLength) {
            return;
        }

        if (normalized !== lastDispatched) {
            timer = setTimeout(() => {
                dispatch(false);
            }, debounceMs);
        }
    });

    function flush(): void {
        clearTimer();
        dispatch(true);
    }

    function clear(): void {
        clearTimer();
        query.value = '';
        dispatch(true);
    }

    function syncFromServer(value: string): void {
        clearTimer();
        const normalized = normalizeSearchQuery(value, maxLength);
        lastDispatched = normalized;

        if (normalizeSearchQuery(query.value, maxLength) !== normalized) {
            query.value = value;
        }
    }

    onBeforeUnmount(cancelPending);

    return {
        query,
        isSearching: readonly(isSearching),
        isTooShort,
        flush,
        clear,
        syncFromServer,
        cancel: cancelPending,
    };
}

/**
 * Shared client-side debounced search handler for local lists (dropdowns, icons)
 * so high-frequency keystrokes never trigger unnecessary filter passes.
 */
export function useClientSearch(
    options: UseClientSearchOptions = {},
): UseClientSearchReturn {
    const debounceMs = options.debounceMs ?? DEFAULT_CLIENT_DEBOUNCE_MS;
    const maxLength = options.maxLength ?? DEFAULT_SEARCH_MAX_LENGTH;

    const query = ref(options.initialValue ?? '');
    const debouncedQuery = ref(
        normalizeSearchQuery(query.value, maxLength).toLowerCase(),
    );
    let timer: ReturnType<typeof setTimeout> | undefined;

    function clearTimer(): void {
        if (timer !== undefined) {
            clearTimeout(timer);
            timer = undefined;
        }
    }

    watch(query, (rawValue) => {
        clearTimer();
        const normalized = normalizeSearchQuery(
            rawValue,
            maxLength,
        ).toLowerCase();

        if (normalized === '') {
            debouncedQuery.value = '';

            return;
        }

        timer = setTimeout(() => {
            debouncedQuery.value = normalized;
        }, debounceMs);
    });

    function clear(): void {
        clearTimer();
        query.value = '';
        debouncedQuery.value = '';
    }

    onBeforeUnmount(clearTimer);

    return {
        query,
        debouncedQuery: readonly(debouncedQuery),
        clear,
    };
}
