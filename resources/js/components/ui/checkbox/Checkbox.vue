<script setup lang="ts">
import type { CheckboxRootEmits, CheckboxRootProps } from 'reka-ui'
import type { HTMLAttributes } from 'vue'
import { computed } from 'vue'
import { Check } from '@lucide/vue'
import { CheckboxIndicator, CheckboxRoot, useForwardProps } from 'reka-ui'
import { cn } from '@/lib/utils'

const props = withDefaults(
  defineProps<
    CheckboxRootProps & {
      class?: HTMLAttributes['class']
      checked?: boolean | 'indeterminate'
    }
  >(),
  {
    checked: undefined,
    modelValue: undefined,
  },
)

const emits = defineEmits<
  CheckboxRootEmits & {
    'update:checked': [value: boolean | 'indeterminate']
  }
>()

const isControlled = computed(
  () => props.modelValue !== undefined || props.checked !== undefined,
)

const currentModelValue = computed(() => {
  if (props.modelValue !== undefined) {
    return props.modelValue
  }
  if (props.checked !== undefined) {
    return props.checked
  }
  return undefined
})

const delegatedProps = computed(() => {
  const { class: _, checked, modelValue, ...delegated } = props

  return delegated
})

const forwarded = useForwardProps(delegatedProps)

function handleUpdate(val: boolean | 'indeterminate') {
  emits('update:modelValue', val)
  emits('update:checked', val)
}
</script>

<template>
  <CheckboxRoot
    v-if="isControlled"
    v-bind="forwarded"
    :model-value="currentModelValue"
    @update:model-value="handleUpdate"
    :class="
      cn(
        'peer size-4 shrink-0 rounded-[4px] border border-input shadow-xs transition-shadow outline-none focus-visible:ring-[3px] focus-visible:border-ring focus-visible:ring-ring/50 data-[state=checked]:bg-primary data-[state=checked]:text-primary-foreground data-[state=checked]:border-primary disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive',
        props.class,
      )
    "
  >
    <CheckboxIndicator
      data-slot="checkbox-indicator"
      class="grid place-content-center text-current transition-none"
    >
      <slot>
        <Check class="size-3.5" />
      </slot>
    </CheckboxIndicator>
  </CheckboxRoot>
  <CheckboxRoot
    v-else
    v-bind="forwarded"
    @update:model-value="handleUpdate"
    :class="
      cn(
        'peer size-4 shrink-0 rounded-[4px] border border-input shadow-xs transition-shadow outline-none focus-visible:ring-[3px] focus-visible:border-ring focus-visible:ring-ring/50 data-[state=checked]:bg-primary data-[state=checked]:text-primary-foreground data-[state=checked]:border-primary disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive',
        props.class,
      )
    "
  >
    <CheckboxIndicator
      data-slot="checkbox-indicator"
      class="grid place-content-center text-current transition-none"
    >
      <slot>
        <Check class="size-3.5" />
      </slot>
    </CheckboxIndicator>
  </CheckboxRoot>
</template>
