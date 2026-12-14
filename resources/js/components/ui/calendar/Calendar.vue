<script setup lang="ts">
import { cn } from '@/lib/utils'
import {
  CalendarCell,
  CalendarCellTrigger,
  CalendarGrid,
  CalendarGridBody,
  CalendarGridHead,
  CalendarGridRow,
  CalendarHeadCell,
  CalendarHeader,
  CalendarNext,
  CalendarPrev,
  CalendarRoot,
  type CalendarRootEmits,
  type CalendarRootProps,
  type DateValue,
  useForwardPropsEmits,
} from 'reka-ui'
import { CalendarDate, getLocalTimeZone, today } from '@internationalized/date'
import { ChevronLeft, ChevronRight } from '@lucide/vue'
import { computed, ref, watch, type HTMLAttributes } from 'vue'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'

const props = withDefaults(
  defineProps<CalendarRootProps & { class?: HTMLAttributes['class'] }>(),
  {
    weekdayFormat: 'short',
  },
)

const emits = defineEmits<CalendarRootEmits>()

const delegatedProps = computed(() => {
  const { class: _, ...delegated } = props
  return delegated
})

const forwarded = useForwardPropsEmits(delegatedProps, emits)

const placeholder = ref<any>(
  (props.modelValue as any) ?? today(getLocalTimeZone()),
)

watch(
  () => props.modelValue,
  (newVal) => {
    if (newVal) {
      placeholder.value = newVal as any
    }
  },
)

const monthNames = [
  'January',
  'February',
  'March',
  'April',
  'May',
  'June',
  'July',
  'August',
  'September',
  'October',
  'November',
  'December',
]

const currentYear = new Date().getFullYear()
const yearOptions = computed(() => {
  const years: number[] = []
  const start = currentYear - 15
  const end = currentYear + 25
  for (let y = start; y <= end; y++) {
    years.push(y)
  }
  return years
})

const selectedMonth = computed({
  get: () => placeholder.value.month,
  set: (val: number) => {
    placeholder.value = placeholder.value.set({ month: Number(val) })
  },
})

const selectedYear = computed({
  get: () => placeholder.value.year,
  set: (val: number) => {
    placeholder.value = placeholder.value.set({ year: Number(val) })
  },
})
</script>

<template>
  <CalendarRoot
    v-slot="{ grid, weekDays }"
    v-bind="forwarded"
    v-model:placeholder="placeholder"
    :class="cn('p-3 select-none', props.class)"
  >
    <CalendarHeader class="relative flex items-center justify-between pt-1 pb-4 gap-2">
      <CalendarPrev
        class="inline-flex size-7 items-center justify-center rounded-md border border-input bg-background p-0 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50 cursor-pointer"
      >
        <ChevronLeft class="size-4" />
      </CalendarPrev>

      <div class="flex items-center gap-1.5">
        <!-- Month Select -->
        <Select
          :model-value="String(selectedMonth)"
          @update:model-value="(v) => (selectedMonth = Number(v))"
        >
          <SelectTrigger
            size="sm"
            class="h-7 gap-1 px-2 text-xs font-semibold"
          >
            <SelectValue />
          </SelectTrigger>
          <SelectContent class="max-h-60">
            <SelectItem
              v-for="(mName, idx) in monthNames"
              :key="idx"
              :value="String(idx + 1)"
            >
              {{ mName }}
            </SelectItem>
          </SelectContent>
        </Select>

        <!-- Year Select -->
        <Select
          :model-value="String(selectedYear)"
          @update:model-value="(v) => (selectedYear = Number(v))"
        >
          <SelectTrigger
            size="sm"
            class="h-7 gap-1 px-2 text-xs font-semibold"
          >
            <SelectValue />
          </SelectTrigger>
          <SelectContent class="max-h-60">
            <SelectItem
              v-for="y in yearOptions"
              :key="y"
              :value="String(y)"
            >
              {{ y }}
            </SelectItem>
          </SelectContent>
        </Select>
      </div>

      <CalendarNext
        class="inline-flex size-7 items-center justify-center rounded-md border border-input bg-background p-0 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50 cursor-pointer"
      >
        <ChevronRight class="size-4" />
      </CalendarNext>
    </CalendarHeader>

    <div class="flex flex-col gap-y-4 sm:flex-row sm:gap-x-4 sm:gap-y-0">
      <CalendarGrid
        v-for="month in grid"
        :key="month.value.toString()"
        class="w-full border-collapse space-y-1"
      >
        <CalendarGridHead>
          <CalendarGridRow class="flex">
            <CalendarHeadCell
              v-for="day in weekDays"
              :key="day"
              class="w-8 rounded-md text-[0.8rem] font-normal text-muted-foreground text-center"
            >
              {{ day }}
            </CalendarHeadCell>
          </CalendarGridRow>
        </CalendarGridHead>

        <CalendarGridBody class="grid">
          <CalendarGridRow
            v-for="(weekDates, index) in month.rows"
            :key="`weekDate-${index}`"
            class="flex w-full mt-2"
          >
            <CalendarCell
              v-for="weekDate in weekDates"
              :key="weekDate.toString()"
              :date="weekDate"
              class="relative size-8 p-0 text-center text-sm focus-within:relative focus-within:z-20 [&:has([data-selected])]:rounded-md [&:has([data-selected])]:bg-accent"
            >
              <CalendarCellTrigger
                :day="weekDate"
                :month="month.value"
                class="inline-flex size-8 items-center justify-center rounded-md text-sm font-normal text-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring data-[selected]:bg-primary data-[selected]:text-primary-foreground data-[selected]:font-semibold data-[selected]:hover:bg-primary data-[selected]:hover:text-primary-foreground data-[disabled]:text-muted-foreground data-[disabled]:opacity-50 data-[unavailable]:text-destructive data-[unavailable]:line-through cursor-pointer"
              />
            </CalendarCell>
          </CalendarGridRow>
        </CalendarGridBody>
      </CalendarGrid>
    </div>
  </CalendarRoot>
</template>
