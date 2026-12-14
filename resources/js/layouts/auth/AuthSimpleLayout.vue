<script lang="ts" setup>
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="relative flex min-h-svh flex-col items-center justify-center bg-background p-6 md:p-10"
    >
        <div
            aria-hidden="true"
            class="pointer-events-none fixed inset-x-0 top-0 h-72 bg-gradient-to-b from-primary/8 via-primary/3 to-transparent"
        />
        <div class="relative w-full max-w-md">
            <div
                class="rounded-2xl border border-border bg-card p-7 shadow-card sm:p-8"
            >
                <div class="mb-6 flex flex-col items-center gap-3 text-center">
                    <Link
                        :href="home()"
                        class="flex flex-col items-center gap-2 font-medium"
                    >
                        <div
                            class="flex size-12 items-center justify-center rounded-xl bg-primary text-primary-foreground shadow-xs"
                        >
                            <AppLogoIcon class="size-7 fill-current" />
                        </div>
                    </Link>
                    <p
                        class="text-xs font-semibold tracking-wider text-primary uppercase"
                    >
                        MONEV Scholarship BJU
                    </p>
                    <div class="space-y-1">
                        <h1
                            class="text-xl font-semibold tracking-tight text-foreground"
                        >
                            {{ title }}
                        </h1>
                        <p class="text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
