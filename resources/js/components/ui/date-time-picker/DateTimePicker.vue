<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { CalendarDate, parseDate } from '@internationalized/date'
import { Calendar as CalendarIcon, Clock, X } from '@lucide/vue'
import { useI18n } from 'vue-i18n'
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover'
import { Calendar } from '@/components/ui/calendar'
import { Button } from '@/components/ui/button'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'

const { t } = useI18n()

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

const selectedHour = ref<string>('00')
const selectedMinute = ref<string>('00')

// Initialize hour and minute from modelValue
watch(
  () => props.modelValue,
  (val) => {
    if (val && val.includes('T')) {
      const timePart = val.split('T')[1] || '00:00'
      const [h, m] = timePart.split(':')
      selectedHour.value = (h || '00').padStart(2, '0')
      selectedMinute.value = (m || '00').padStart(2, '0')
    } else if (val && val.includes(' ')) {
      const timePart = val.split(' ')[1] || '00:00'
      const [h, m] = timePart.split(':')
      selectedHour.value = (h || '00').padStart(2, '0')
      selectedMinute.value = (m || '00').padStart(2, '0')
    }
  },
  { immediate: true }
)

const dateValue = computed({
  get() {
    if (!props.modelValue) {
      return undefined
    }
    try {
      const cleanDate = props.modelValue.split('T')[0].split(' ')[0]
      return parseDate(cleanDate)
    } catch {
      return undefined
    }
  },
  set(val: CalendarDate | undefined) {
    if (val) {
      const dateStr = val.toString()
      const formatted = `${dateStr}T${selectedHour.value}:${selectedMinute.value}`
      emit('update:modelValue', formatted)
    } else {
      emit('update:modelValue', '')
    }
  },
})

function updateTime(h: string, m: string) {
  selectedHour.value = h
  selectedMinute.value = m
  if (dateValue.value) {
    const dateStr = dateValue.value.toString()
    const formatted = `${dateStr}T${h}:${m}`
    emit('update:modelValue', formatted)
  }
}

function handleHourChange(val: any) {
  if (typeof val === 'string') {
    updateTime(val, selectedMinute.value)
  }
}

function handleMinuteChange(val: any) {
  if (typeof val === 'string') {
    updateTime(selectedHour.value, val)
  }
}

function setNow() {
  const now = new Date()
  const year = now.getFullYear()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')
  const hours = String(now.getHours()).padStart(2, '0')
  const minutes = String(now.getMinutes()).padStart(2, '0')

  selectedHour.value = hours
  selectedMinute.value = minutes

  emit('update:modelValue', `${year}-${month}-${day}T${hours}:${minutes}`)
}

const hoursList = Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0'))
const minutesList = Array.from({ length: 12 }, (_, i) => String(i * 5).padStart(2, '0'))

const formattedDisplay = computed(() => {
  if (!props.modelValue) {
    return ''
  }
  try {
    const [datePart, timePart] = props.modelValue.includes('T')
      ? props.modelValue.split('T')
      : props.modelValue.split(' ')

    const [year, month, day] = datePart.split('-')
    if (!year || !month || !day) {
      return props.modelValue
    }
    const d = new Date(Number(year), Number(month) - 1, Number(day))
    const formattedDate = d.toLocaleDateString(undefined, {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
    })

    const timeFormatted = timePart ? timePart.substring(0, 5) : '00:00'
    return `${formattedDate} ${timeFormatted}`
  } catch {
    return props.modelValue
  }
})

function clearDateTime(e: Event) {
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
        <span class="truncate">{{ formattedDisplay || placeholder || t('common.date_time.placeholder') }}</span>
        <button
          v-if="modelValue && !disabled"
          type="button"
          class="ml-auto rounded-full p-0.5 text-muted-foreground hover:text-foreground hover:bg-muted"
          @click="clearDateTime"
        >
          <X class="size-3.5" />
        </button>
      </Button>
    </PopoverTrigger>
    <PopoverContent class="w-auto p-4 space-y-4" align="start">
      <!-- Calendar View -->
      <Calendar v-model="dateValue" initial-focus />

      <!-- Time Selection Section -->
      <div class="border-t border-border pt-3 flex items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 text-xs text-muted-foreground font-medium">
          <Clock class="size-3.5 text-primary" />
          <span>{{ t('common.date_time.time') }}</span>
        </div>

        <div class="flex items-center gap-2">
          <!-- Hours -->
          <Select :model-value="selectedHour" @update:model-value="handleHourChange">
            <SelectTrigger class="h-8 w-[68px] text-xs">
              <SelectValue />
            </SelectTrigger>
            <SelectContent class="max-h-48">
              <SelectItem v-for="h in hoursList" :key="h" :value="h" class="text-xs">
                {{ h }}
              </SelectItem>
            </SelectContent>
          </Select>

          <span class="text-xs font-semibold text-muted-foreground">:</span>

          <!-- Minutes -->
          <Select :model-value="selectedMinute" @update:model-value="handleMinuteChange">
            <SelectTrigger class="h-8 w-[68px] text-xs">
              <SelectValue />
            </SelectTrigger>
            <SelectContent class="max-h-48">
              <SelectItem v-for="m in minutesList" :key="m" :value="m" class="text-xs">
                {{ m }}
              </SelectItem>
            </SelectContent>
          </Select>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="border-t border-border pt-3 flex items-center justify-between gap-2">
        <Button variant="ghost" size="sm" class="h-7 px-2 text-xs" @click="setNow">
          {{ t('common.date_time.now') }}
        </Button>
        <Button variant="default" size="sm" class="h-7 px-3 text-xs" @click="isOpen = false">
          {{ t('common.actions.done') }}
        </Button>
      </div>
    </PopoverContent>
  </Popover>
</template>
