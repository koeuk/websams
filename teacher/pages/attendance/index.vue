<template>
  <div class="animate-fade-in">
    <div class="mb-8">
      <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Attendance History') }}</h2>
      <p class="text-sm text-slate-500 mt-1">{{ __('View past attendance records for your classes') }}</p>
    </div>

    <div class="card overflow-hidden">
      <div class="p-4 border-b border-slate-100 bg-slate-50/40">
        <div class="flex flex-wrap gap-3 items-end">
          <div class="flex-1 min-w-[220px]">
            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Search') }}</label>
            <Input v-model="search" type="text" :placeholder="__('Search student, class or subject...')" />
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Class') }}</label>
            <AppCombobox
              v-model="selectedClass"
              :options="classOptions"
              :placeholder="__('All Classes')"
              :search-placeholder="__('Search class...')"
              @update:model-value="page = 1; loadAttendance()"
            />
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('From') }}</label>
            <AppDatePicker v-model="dateFrom" :placeholder="__('From date')" @update:model-value="page = 1; loadAttendance()" />
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('To') }}</label>
            <AppDatePicker v-model="dateTo" :placeholder="__('To date')" @update:model-value="page = 1; loadAttendance()" />
          </div>
          <Button
            v-if="hasFilters"
            variant="outline"
            @click="clearFilters"
            class="self-end flex items-center gap-2 text-slate-500"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            {{ __('Clear Filters') }}
          </Button>
        </div>
      </div>

      <div v-if="loading" class="p-12 text-center text-slate-400 text-sm">{{ __('Loading...') }}</div>

      <template v-else>
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>{{ __('Date') }}</TableHead>
            <TableHead>{{ __('Time Slot') }}</TableHead>
            <TableHead>{{ __('Student') }}</TableHead>
            <TableHead>{{ __('Class') }}</TableHead>
            <TableHead>{{ __('Subject') }}</TableHead>
            <TableHead>{{ __('Status') }}</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <TableRow v-for="record in rows" :key="record.id">
            <TableCell class="font-medium text-slate-900">{{ formatDate(record.date) }}</TableCell>
            <TableCell>{{ record.time_slot?.name || '-' }}</TableCell>
            <TableCell class="font-semibold text-slate-900">{{ record.student?.name }}</TableCell>
            <TableCell>{{ record.class_subject?.school_class?.name }}</TableCell>
            <TableCell>{{ record.class_subject?.subject?.name }}</TableCell>
            <TableCell><span class="badge" :class="statusClass(record.status)">{{ __(statusLabel(record.status)) }}</span></TableCell>
          </TableRow>
          <TableRow v-if="!rows.length">
            <TableCell colspan="6" class="p-0">
              <Empty class="border-0 rounded-none">
                <EmptyHeader>
                  <EmptyMedia variant="icon"><ClipboardList class="w-6 h-6" /></EmptyMedia>
                  <EmptyTitle>{{ __('No attendance records') }}</EmptyTitle>
                  <EmptyDescription>{{ __('Try adjusting your filters to find records.') }}</EmptyDescription>
                </EmptyHeader>
              </Empty>
            </TableCell>
          </TableRow>
        </TableBody>
      </Table>
      <AppPager :meta="attendance" @change="goToPage" />
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { ClipboardList } from 'lucide-vue-next'

definePageMeta({ middleware: 'auth' })

const { apiFetch } = useApi()
const { locale } = useI18n()
const dateLocale = computed(() => ({ en: 'en-US', km: 'km-KH', zh: 'zh-CN' } as Record<string, string>)[locale.value] ?? 'en-US')
const formatDate = (date: string) => date ? new Date(date).toLocaleDateString(dateLocale.value, { year: 'numeric', month: 'short', day: 'numeric' }) : '-'

const classes = ref<any[]>([])
const attendance = ref<any>({ data: [] })
const selectedClass = ref('')
const dateFrom = ref('')
const dateTo = ref('')
const loading = ref(true)
const page = ref(1)
const rows = computed(() => attendance.value?.data ?? [])
const search = useDebouncedSearch(() => { page.value = 1; loadAttendance() })
const goToPage = (pageNumber: number) => { page.value = pageNumber; loadAttendance() }

const classOptions = computed(() => [
  { value: '', label: __('All Classes') },
  ...classes.value.map((schoolClass: any) => ({
    value: String(schoolClass.id),
    label: `${schoolClass.school_class?.name} - ${schoolClass.subject?.name}`,
  })),
])

const statusLabel = (status: string) => ({
  present: 'Present',
  absent:  'Absent',
  late:    'Late',
  excused: 'Excused',
} as Record<string, string>)[status] ?? status

onMounted(async () => {
  try {
    classes.value = await apiFetch('/teacher/classes')
    await loadAttendance()
  } catch {}
  loading.value = false
})

const loadAttendance = async () => {
  const params = new URLSearchParams()
  if (selectedClass.value) params.set('filter[class_subject_id]', selectedClass.value)
  if (dateFrom.value) params.set('filter[date_from]', dateFrom.value)
  if (dateTo.value) params.set('filter[date_to]', dateTo.value)
  if (search.value.trim()) params.set('filter[search]', search.value.trim())
  params.set('page', String(page.value))
  try {
    attendance.value = await apiFetch(`/teacher/attendance?${params.toString()}`)
  } catch {}
}

const hasFilters = computed(() => !!(selectedClass.value || dateFrom.value || dateTo.value))

const clearFilters = () => {
  selectedClass.value = ''
  dateFrom.value = ''
  dateTo.value = ''
  loadAttendance()
}

const statusClass = (status: string) => ({
  'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200': status === 'present',
  'bg-rose-50 text-rose-700 ring-1 ring-rose-200': status === 'absent',
  'bg-amber-50 text-amber-700 ring-1 ring-amber-200': status === 'late',
  'bg-sky-50 text-sky-700 ring-1 ring-sky-200': status === 'excused',
})
</script>
