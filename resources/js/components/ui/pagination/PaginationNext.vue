<script setup lang="ts">
import type { PaginationNextProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { ChevronRight } from "lucide-vue-next"
import { PaginationNext } from "reka-ui"
import { buttonVariants } from "@/components/ui/button"
import { cn } from "@/lib/utils"

const props = withDefaults(
  defineProps<PaginationNextProps & { class?: HTMLAttributes["class"] }>(),
  {
    asChild: false,
  },
)
</script>

<template>
  <PaginationNext
    data-slot="pagination-next"
    v-bind="props"
    :class="
      cn(
        buttonVariants({
          variant: 'ghost',
          size: 'default',
        }),
        'gap-1 px-2.5 sm:pl-2.5',
        props.class,
      )
    "
  >
    <slot>
      <span class="hidden sm:block">Next</span>
      <ChevronRight class="size-4" />
    </slot>
  </PaginationNext>
</template>
