<script setup lang="ts">
import { computed, ref } from 'vue'
import { CalendarDate, parseDate } from '@internationalized/date'
import { Calendar as CalendarIcon, X } from '@lucide/vue'
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover'
import { Calendar } from '@/components/ui/calendar'
import { Button } from '@/components/ui/button'

const props = defineProps<{
  modelValue?: string | null
  placeholder?: string
  disabled?: boolean
  id?: string
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void
}>()

const isOpen = ref(false)

const dateValue = computed({
  get() {
    if (!props.modelValue) {
      return undefined
    }
    try {
      const cleanDate = props.modelValue.split('T')[0]
      return parseDate(cleanDate)
    } catch {
      return undefined
    }
  },
  set(val: CalendarDate | undefined) {
    if (val) {
      emit('update:modelValue', val.toString())
      isOpen.value = false
    } else {
      emit('update:modelValue', '')
    }
  },
})

const formattedDisplay = computed(() => {
  if (!props.modelValue) {
    return ''
  }
  try {
    const cleanDate = props.modelValue.split('T')[0]
    const [year, month, day] = cleanDate.split('-')
    if (!year || !month || !day) {
      return props.modelValue
    }
    const d = new Date(Number(year), Number(month) - 1, Number(day))
    return d.toLocaleDateString(undefined, {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
    })
  } catch {
    return props.modelValue
  }
})

function clearDate(e: Event) {
  e.stopPropagation()
  emit('update:modelValue', '')
}
</script>

<template>
  <Popover v-model:open="isOpen">
    <PopoverTrigger as-child>
      <Button
        :id="id"
        variant="outline"
        type="button"
        :disabled="disabled"
        class="w-full justify-start text-left font-normal border-input bg-background hover:bg-accent hover:text-accent-foreground"
        :class="!modelValue ? 'text-muted-foreground' : 'text-foreground'"
      >
        <CalendarIcon class="mr-2 size-4 text-muted-foreground shrink-0" />
        <span class="truncate">{{ formattedDisplay || placeholder || 'Pick a date' }}</span>
        <button
          v-if="modelValue && !disabled"
          type="button"
          class="ml-auto rounded-full p-0.5 text-muted-foreground hover:text-foreground hover:bg-muted"
          @click="clearDate"
        >
          <X class="size-3.5" />
        </button>
      </Button>
    </PopoverTrigger>
    <PopoverContent class="w-auto p-0" align="start">
      <Calendar v-model="dateValue" initial-focus />
    </PopoverContent>
  </Popover>
</template>
