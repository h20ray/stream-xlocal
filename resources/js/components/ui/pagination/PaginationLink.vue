<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { type ButtonVariants, buttonVariants } from "@/components/ui/button"
import { cn } from "@/lib/utils"

interface Props {
  isActive?: boolean
  size?: ButtonVariants["size"]
  class?: HTMLAttributes["class"]
  href?: string
}

const props = withDefaults(defineProps<Props>(), {
  size: "icon",
  href: "#",
})
</script>

<template>
  <a
    data-slot="pagination-link"
    :aria-current="isActive ? 'page' : undefined"
    :href="href"
    :class="
      cn(
        buttonVariants({
          variant: isActive ? 'outline' : 'ghost',
          size,
        }),
        props.class,
      )
    "
  >
    <slot />
  </a>
</template>
