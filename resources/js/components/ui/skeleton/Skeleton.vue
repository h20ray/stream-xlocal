<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"

interface SkeletonProps {
  class?: HTMLAttributes["class"]
  shimmer?: boolean
}

const props = withDefaults(defineProps<SkeletonProps>(), {
  shimmer: false,
})
</script>

<template>
  <div
    data-slot="skeleton"
    :class="cn('animate-pulse rounded-md bg-primary/10', props.shimmer && 'animate-shimmer', props.class)"
  />
</template>
