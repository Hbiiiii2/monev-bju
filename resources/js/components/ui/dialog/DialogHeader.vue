<script lang="ts" setup>
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <div
    :class="cn('flex min-w-0 flex-col gap-1.5 pr-8 text-left', props.class)"
    data-slot="dialog-header"
  >
    <slot />
  </div>
</template>
