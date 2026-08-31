<script setup lang="ts">
import type { PaginationPrevProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { ChevronLeft } from "lucide-vue-next"
import { PaginationPrev } from "reka-ui"
import { buttonVariants } from "@/components/ui/button"
import { cn } from "@/lib/utils"

const props = withDefaults(
  defineProps<PaginationPrevProps & { class?: HTMLAttributes["class"] }>(),
  {
    asChild: false,
  },
)
</script>

<template>
  <PaginationPrev
    data-slot="pagination-previous"
    v-bind="props"
    :class="
      cn(
        buttonVariants({
          variant: 'ghost',
          size: 'default',
        }),
        'gap-1 px-2.5 sm:pr-2.5',
        props.class,
      )
    "
  >
    <slot>
      <ChevronLeft class="size-4" />
      <span class="hidden sm:block">Previous</span>
    </slot>
  </PaginationPrev>
</template>
