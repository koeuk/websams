<template>
  <div class="animate-fade-in">
    <div class="mb-7">
      <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-beltei-gold mb-1.5">{{ __('Requests') }}</p>
      <h2 class="page-title text-[28px] sm:text-[32px]">{{ __('Excuse Requests') }}</h2>
      <div class="gold-rule mt-3"></div>
      <p class="text-sm text-slate-500 mt-3">{{ __('Submit excuses for absent attendance records') }}</p>
    </div>

    <div v-if="successMsg" class="mb-5 flex items-center gap-2.5 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[13px] text-emerald-700 animate-fade-in">
      <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>
      {{ successMsg }}
    </div>

    <div v-if="loading" class="card p-12 text-center text-slate-400 text-sm">{{ __('Loading...') }}</div>

    <template v-else>
      <!-- Absences to excuse -->
      <div class="card overflow-hidden mb-6">
        <div class="section-head">
          <span class="inline-block w-2.5 h-2.5 rounded-[3px] shrink-0 bg-rose-500" style="box-shadow:0 0 0 3px rgba(239,68,68,0.12);"></span>
          <h3 class="section-title">{{ __('Absent Records') }}</h3>
          <Input v-model="absenceSearch" type="text" :placeholder="__('Search class or subject...')" class="ml-auto h-8 w-56 text-[13px]" />
        </div>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{{ __('Date') }}</TableHead>
              <TableHead>{{ __('Class') }}</TableHead>
              <TableHead>{{ __('Subject') }}</TableHead>
              <TableHead class="text-right">{{ __('Actions') }}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow v-for="r in absences" :key="r.id">
              <TableCell class="font-semibold text-slate-900">{{ formatDate(r.date) }}</TableCell>
              <TableCell>{{ r.class_subject?.school_class?.name }}</TableCell>
              <TableCell>{{ r.class_subject?.subject?.name }}</TableCell>
              <TableCell class="text-right">
                <RowActions
                  v-if="!r.excuse_request_exists"
                  :items="[{ label: __('Request Excuse'), icon: FilePlus, iconClass: 'text-emerald-600', onSelect: () => openForm(r) }]"
                />
                <span v-else class="badge bg-amber-50 text-amber-700 ring-1 ring-amber-200">{{ __('Submitted') }}</span>
              </TableCell>
            </TableRow>
            <TableRow v-if="!absences.length">
              <TableCell colspan="4" class="p-0">
                <Empty class="border-0 rounded-none py-10">
                  <EmptyHeader>
                    <EmptyMedia variant="icon"><ClipboardCheck class="w-6 h-6" /></EmptyMedia>
                    <EmptyTitle>{{ __('No absent records') }}</EmptyTitle>
                    <EmptyDescription>{{ __('You have no unexcused absences.') }}</EmptyDescription>
                  </EmptyHeader>
                </Empty>
              </TableCell>
            </TableRow>
          </TableBody>
        </Table>
        <AppPager :meta="attendance" @change="goToAbsencePage" />
      </div>

      <!-- Submitted requests -->
      <div class="card overflow-hidden">
        <div class="section-head">
          <span class="section-tick"></span>
          <h3 class="section-title">{{ __('My Requests') }}</h3>
          <Input v-model="requestSearch" type="text" :placeholder="__('Search class or reason...')" class="ml-auto h-8 w-56 text-[13px]" />
        </div>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{{ __('Date') }}</TableHead>
              <TableHead>{{ __('Class') }}</TableHead>
              <TableHead>{{ __('Reason') }}</TableHead>
              <TableHead>{{ __('Status') }}</TableHead>
              <TableHead>{{ __('Note') }}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow v-for="e in requests" :key="e.id">
              <TableCell class="font-semibold text-slate-900">{{ formatDate(e.attendance?.date) }}</TableCell>
              <TableCell>{{ e.attendance?.class_subject?.school_class?.name }}</TableCell>
              <TableCell class="max-w-[180px] truncate text-slate-500">{{ e.reason }}</TableCell>
              <TableCell><span class="badge" :class="statusConfig[e.status]">{{ __(e.status) }}</span></TableCell>
              <TableCell class="text-slate-400">{{ e.reviewer_note || '—' }}</TableCell>
            </TableRow>
            <TableRow v-if="!requests.length">
              <TableCell colspan="5" class="p-0">
                <Empty class="border-0 rounded-none py-10">
                  <EmptyHeader>
                    <EmptyMedia variant="icon"><FileText class="w-6 h-6" /></EmptyMedia>
                    <EmptyTitle>{{ __('No requests submitted') }}</EmptyTitle>
                    <EmptyDescription>{{ __('Submit an excuse from the absent records above.') }}</EmptyDescription>
                  </EmptyHeader>
                </Empty>
              </TableCell>
            </TableRow>
          </TableBody>
        </Table>
        <AppPager :meta="excuses" @change="goToRequestPage" />
      </div>
    </template>

    <!-- Excuse submission dialog -->
    <Dialog :open="showForm" @update:open="(v) => !v && (showForm = false)">
      <DialogContent class="max-w-md">
        <DialogHeader>
          <DialogTitle>{{ __('Request Excuse') }}</DialogTitle>
          <DialogDescription v-if="selectedAttendance">
            {{ selectedAttendance.date }} · {{ selectedAttendance.class_subject?.subject?.name }}
          </DialogDescription>
        </DialogHeader>
        <div class="space-y-1.5">
          <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('Reason') }}</Label>
          <Textarea
            v-model="reason"
            :rows="4"
            class="resize-none"
            :placeholder="__('Explain your reason for absence...')"
          />
        </div>
        <DialogFooter class="gap-2">
          <Button variant="outline" @click="showForm = false">{{ __('Cancel') }}</Button>
          <Button :disabled="submitting || !reason.trim()" @click="submit">
            {{ submitting ? __('Submitting...') : __('Submit Request') }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { ClipboardCheck, FilePlus, FileText } from 'lucide-vue-next'

definePageMeta({ middleware: 'auth' })

const { apiFetch } = useApi()
const attendance = ref<any>({ data: [] })
const excuses = ref<any>({ data: [] })
const loading = ref(true)
const showForm = ref(false)
const selectedAttendance = ref<any>(null)
const reason = ref('')
const submitting = ref(false)
const successMsg = ref('')

const absencePage = ref(1)
const requestPage = ref(1)

const loadAbsences = async () => {
  const params = new URLSearchParams({ 'filter[status]': 'absent', page: String(absencePage.value) })
  if (absenceSearch.value.trim()) params.set('filter[search]', absenceSearch.value.trim())
  try { attendance.value = await apiFetch(`/student/attendance?${params}`) } catch {}
}
const loadRequests = async () => {
  const params = new URLSearchParams({ page: String(requestPage.value) })
  if (requestSearch.value.trim()) params.set('filter[search]', requestSearch.value.trim())
  try { excuses.value = await apiFetch(`/student/excuse-requests?${params}`) } catch {}
}

const absenceSearch = useDebouncedSearch(() => { absencePage.value = 1; loadAbsences() })
const requestSearch = useDebouncedSearch(() => { requestPage.value = 1; loadRequests() })
const goToAbsencePage = (p: number) => { absencePage.value = p; loadAbsences() }
const goToRequestPage = (p: number) => { requestPage.value = p; loadRequests() }

onMounted(async () => {
  await Promise.all([loadAbsences(), loadRequests()])
  loading.value = false
})

const absences = computed(() => attendance.value?.data ?? [])


const requests = computed(() => excuses.value?.data ?? [])

const openForm = (record: any) => {
  selectedAttendance.value = record
  reason.value = ''
  showForm.value = true
}

const submit = async () => {
  if (!selectedAttendance.value || !reason.value.trim()) return
  submitting.value = true
  try {
    await apiFetch('/student/excuse-requests', {
      method: 'POST',
      body: { attendance_id: selectedAttendance.value.id, reason: reason.value },
    })
    showForm.value = false
    successMsg.value = __('Excuse request submitted successfully.')
    await Promise.all([loadAbsences(), loadRequests()])
    setTimeout(() => { successMsg.value = '' }, 4000)
  } catch {}
  submitting.value = false
}

const statusConfig: Record<string, string> = {
  pending:  'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
  approved: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
  rejected: 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
}

const { locale } = useI18n()
const dateLocale = computed(() => ({ en: 'en-US', km: 'km-KH', zh: 'zh-CN' } as Record<string, string>)[locale.value] ?? 'en-US')
const formatDate = (d: string) => d ? new Date(d).toLocaleDateString(dateLocale.value, { year: 'numeric', month: 'short', day: 'numeric' }) : '-'
</script>
