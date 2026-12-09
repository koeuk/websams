<template>
  <div class="animate-fade-in">
    <div class="mb-7">
      <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-beltei-gold mb-1.5">{{ __('Records') }}</p>
      <h2 class="page-title text-[28px] sm:text-[32px]">{{ __('My Attendance') }}</h2>
      <div class="gold-rule mt-3"></div>
      <p class="text-sm text-slate-500 mt-3">{{ __('View and filter your attendance records') }}</p>
    </div>

    <!-- Filters -->
    <div v-if="!loading && stats.total > 0" class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-5 stagger-children">
      <div class="card stat-card stat-card-navy px-5 py-4 animate-fade-in-up">
        <p class="stat-label">{{ __('Total') }}</p>
        <p class="stat-value text-2xl mt-1.5">{{ stats.total }}</p>
      </div>
      <div class="card stat-card stat-card-emerald px-5 py-4 animate-fade-in-up">
        <p class="stat-label">{{ __('Present') }}</p>
        <p class="stat-value text-2xl mt-1.5 text-emerald-700">{{ stats.present }}</p>
      </div>
      <div class="card stat-card stat-card-rose px-5 py-4 animate-fade-in-up">
        <p class="stat-label">{{ __('Absent') }}</p>
        <p class="stat-value text-2xl mt-1.5 text-rose-700">{{ stats.absent }}</p>
      </div>
      <div class="card stat-card stat-card-gold px-5 py-4 animate-fade-in-up">
        <p class="stat-label">{{ __('Rate') }}</p>
        <p class="stat-value text-2xl mt-1.5" :class="stats.rate >= 80 ? 'text-emerald-700' : stats.rate >= 60 ? 'text-amber-700' : 'text-rose-700'">
          {{ stats.rate }}%
        </p>
      </div>
    </div>

    <div class="card overflow-hidden">
      <div class="p-4 border-b border-slate-100 bg-slate-50/40">
        <div class="flex flex-wrap gap-3 items-end">
          <div class="flex-1 min-w-[220px]">
            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Search') }}</label>
            <Input v-model="search" type="text" :placeholder="__('Search class, subject or status...')" />
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-[0.1em] mb-1.5">{{ __('From') }}</label>
            <DatePicker v-model="dateFrom" :placeholder="__('Start date')" @update:model-value="page = 1; loadAttendance()" />
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-[0.1em] mb-1.5">{{ __('To') }}</label>
            <DatePicker v-model="dateTo" :placeholder="__('End date')" @update:model-value="page = 1; loadAttendance()" />
          </div>
          <Button
            v-if="dateFrom || dateTo"
            variant="outline"
            @click="dateFrom = ''; dateTo = ''; page = 1; loadAttendance()"
            class="flex items-center gap-2"
          >
            {{ __('Clear') }}
          </Button>
        </div>
      </div>

    <!-- Mini stats (shown when data exists) -->

      <div v-if="loading" class="p-12 text-center text-slate-400 text-sm">{{ __('Loading...') }}</div>

      <template v-else>
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>{{ __('Date') }}</TableHead>
            <TableHead>{{ __('Time Slot') }}</TableHead>
            <TableHead>{{ __('Class') }}</TableHead>
            <TableHead>{{ __('Subject') }}</TableHead>
            <TableHead>{{ __('Status') }}</TableHead>
            <TableHead>{{ __('Remarks') }}</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <TableRow v-for="record in records" :key="record.id">
            <TableCell class="font-semibold text-slate-900">{{ formatDate(record.date) }}</TableCell>
            <TableCell class="text-slate-500">{{ record.time_slot?.name || '-' }}</TableCell>
            <TableCell>{{ record.class_subject?.school_class?.name }}</TableCell>
            <TableCell>{{ record.class_subject?.subject?.name }}</TableCell>
            <TableCell>
              <span class="badge" :class="statusConfig[record.status] ?? ''">{{ __(({ present: 'Present', absent: 'Absent', late: 'Late', excused: 'Excused' } as Record<string, string>)[record.status] ?? record.status) }}</span>
            </TableCell>
            <TableCell class="text-slate-500">{{ record.remarks || '-' }}</TableCell>
          </TableRow>
          <TableRow v-if="!records.length">
            <TableCell colspan="6" class="p-0">
              <Empty class="border-0 rounded-none">
                <EmptyHeader>
                  <EmptyMedia variant="icon"><ClipboardList class="w-6 h-6" /></EmptyMedia>
                  <EmptyTitle>{{ __('No attendance records') }}</EmptyTitle>
                  <EmptyDescription>{{ __('No records found for the selected date range.') }}</EmptyDescription>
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
import { ref, computed, onMounted } from 'vue'
import { ClipboardList } from 'lucide-vue-next'

definePageMeta({ middleware: 'auth' })

const { apiFetch } = useApi()

const attendance = ref<any>({ data: [] })
const dateFrom = ref('')
const dateTo = ref('')
const loading = ref(true)
const page = ref(1)
const search = useDebouncedSearch(() => { page.value = 1; loadAttendance() })
const goToPage = (pageNumber: number) => { page.value = pageNumber; loadAttendance() }

onMounted(async () => {
  await loadAttendance()
  loading.value = false
})

const loadAttendance = async () => {
  const params = new URLSearchParams()
  if (dateFrom.value) params.set('filter[date_from]', dateFrom.value)
  if (dateTo.value) params.set('filter[date_to]', dateTo.value)
  if (search.value.trim()) params.set('filter[search]', search.value.trim())
  params.set('page', String(page.value))
  try { attendance.value = await apiFetch(`/student/attendance?${params.toString()}`) } catch {}
}

const records = computed(() => attendance.value?.data ?? [])

const stats = computed(() => {
  const data = records.value
  const total = data.length
  const present = data.filter((record: any) => record.status === 'present').length
  const absent = data.filter((record: any) => record.status === 'absent').length
  const late = data.filter((record: any) => record.status === 'late').length
  const rate = total ? Math.round((present / total) * 100) : 0
  return { total, present, absent, late, rate }
})

const statusConfig: Record<string, string> = {
  present: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
  absent:  'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
  late:    'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
  excused: 'bg-sky-50 text-sky-700 ring-1 ring-sky-200',
}

const { locale } = useI18n()
const dateLocale = computed(() => ({ en: 'en-US', km: 'km-KH', zh: 'zh-CN' } as Record<string, string>)[locale.value] ?? 'en-US')
const formatDate = (value: string | null | undefined) => {
  if (!value) return '-'
  const date = new Date(value)
  if (isNaN(date.getTime())) return value
  return date.toLocaleDateString(dateLocale.value, { year: 'numeric', month: 'short', day: 'numeric' })
}
</script>
