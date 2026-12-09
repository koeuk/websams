<template>
  <div class="animate-fade-in">
    <div class="mb-7">
      <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-beltei-gold mb-1.5">{{ __('Requests') }}</p>
      <h2 class="page-title text-[28px] sm:text-[32px]">{{ __('Excuse Requests') }}</h2>
      <div class="gold-rule mt-3"></div>
      <p class="text-sm text-slate-500 mt-3">{{ __('Submit excuses for absences, or ask in advance for days you will miss') }}</p>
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
            <TableRow v-for="absence in absences" :key="absence.id">
              <TableCell class="font-semibold text-slate-900">{{ formatDate(absence.date) }}</TableCell>
              <TableCell>{{ absence.class_subject?.school_class?.name }}</TableCell>
              <TableCell>{{ absence.class_subject?.subject?.name }}</TableCell>
              <TableCell class="text-right">
                <RowActions
                  v-if="!absence.excuse_request_exists"
                  :items="[{ label: __('Request Excuse'), icon: FilePlus, iconClass: 'text-emerald-600', onSelect: () => openForm(absence) }]"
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
          <Button size="sm" variant="outline" class="ml-auto h-8" @click="openAdvance">{{ __('Request in Advance') }}</Button>
          <Input v-model="requestSearch" type="text" :placeholder="__('Search class or reason...')" class="h-8 w-56 text-[13px]" />
        </div>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{{ __('Date') }}</TableHead>
              <TableHead>{{ __('Class') }}</TableHead>
              <TableHead>{{ __('Type') }}</TableHead>
              <TableHead>{{ __('Reason') }}</TableHead>
              <TableHead>{{ __('Status') }}</TableHead>
              <TableHead>{{ __('Note') }}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow v-for="request in requests" :key="request.id">
              <TableCell class="font-semibold text-slate-900 whitespace-nowrap">
                {{ formatRange(request.date_from ?? request.attendance?.date, request.date_to) }}
                <span v-if="!request.attendance_id" class="block text-[11px] font-normal text-sky-600">{{ __('In advance') }}</span>
              </TableCell>
              <TableCell>
                {{ (request.class_subject ?? request.attendance?.class_subject)?.school_class?.name }}
                <span class="block text-[12px] text-slate-400">{{ (request.class_subject ?? request.attendance?.class_subject)?.subject?.name }}</span>
              </TableCell>
              <TableCell class="text-slate-600">{{ typeLabel(request.type) }}</TableCell>
              <TableCell class="max-w-[180px] text-slate-500">
                <span class="block truncate">{{ request.reason }}</span>
                <a v-if="request.attachment_url" :href="request.attachment_url" target="_blank" rel="noopener" class="text-[12px] text-emerald-700 hover:underline">📎 {{ __('Attachment') }}</a>
              </TableCell>
              <TableCell><span class="badge" :class="statusConfig[request.status]">{{ __(request.status) }}</span></TableCell>
              <TableCell class="text-slate-400">{{ request.reviewer_note || '—' }}</TableCell>
            </TableRow>
            <TableRow v-if="!requests.length">
              <TableCell colspan="6" class="p-0">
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
    <Dialog :open="showForm" @update:open="(isOpen) => !isOpen && (showForm = false)">
      <DialogContent class="max-w-md">
        <DialogHeader>
          <DialogTitle>{{ advance ? __('Request in Advance') : __('Request Excuse') }}</DialogTitle>
          <DialogDescription v-if="selectedAttendance">
            {{ selectedAttendance.date }} · {{ selectedAttendance.class_subject?.subject?.name }}
          </DialogDescription>
          <DialogDescription v-else>{{ __('Tell your teacher before you miss a class.') }}</DialogDescription>
        </DialogHeader>
        <div v-if="advance" class="space-y-3">
          <div class="space-y-1.5">
            <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('Class') }}</Label>
            <select v-model="classSubjectId" class="w-full h-9 rounded-md border border-line bg-card px-3 text-[13px]">
              <option value="" disabled>{{ __('Select a class...') }}</option>
              <option v-for="option in classSubjects" :key="option.id" :value="option.id">{{ option.class_name }} — {{ option.subject_name }}</option>
            </select>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1.5">
              <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('From') }}</Label>
              <Input v-model="dateFrom" type="date" :min="today" />
            </div>
            <div class="space-y-1.5">
              <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('To') }}</Label>
              <Input v-model="dateTo" type="date" :min="dateFrom || today" />
            </div>
          </div>
        </div>
        <div class="space-y-1.5">
          <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('Type') }}</Label>
          <div class="grid grid-cols-4 gap-1.5">
            <button
              v-for="option in types" :key="option.value" type="button"
              class="h-9 rounded-lg border text-[12px] font-medium transition-colors cursor-pointer"
              :class="excuseType === option.value ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-line text-slate-600 hover:bg-muted'"
              @click="excuseType = option.value"
            >{{ option.label }}</button>
          </div>
        </div>
        <div class="space-y-1.5">
          <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('Reason') }}</Label>
          <Textarea
            v-model="reason"
            :rows="4"
            class="resize-none"
            :placeholder="__('Explain your reason for absence...')"
          />
        </div>
        <div class="space-y-1.5">
          <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('Attachment') }} <span class="normal-case font-normal text-slate-400">({{ __('optional') }})</span></Label>
          <input type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="block w-full text-[13px] text-slate-600" @change="onFile" />
          <p class="text-[11px] text-slate-400">{{ __('e.g. a medical certificate · JPG, PNG or PDF, max 5 MB') }}</p>
        </div>
        <p v-if="formError" class="text-[13px] text-rose-600">{{ formError }}</p>
        <DialogFooter class="gap-2">
          <Button variant="outline" @click="showForm = false">{{ __('Cancel') }}</Button>
          <Button :disabled="submitting || !reason.trim() || (advance && (!classSubjectId || !dateFrom))" @click="submit">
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
const goToAbsencePage = (pageNumber: number) => { absencePage.value = pageNumber; loadAbsences() }
const goToRequestPage = (pageNumber: number) => { requestPage.value = pageNumber; loadRequests() }

onMounted(async () => {
  await Promise.all([loadAbsences(), loadRequests()])
  loading.value = false
})

const absences = computed(() => attendance.value?.data ?? [])


const requests = computed(() => excuses.value?.data ?? [])

// Form state shared by "excuse this absence" and "request in advance"
const advance = ref(false)
const excuseType = ref('sick')
const attachment = ref<File | null>(null)
const classSubjects = ref<any[]>([])
const classSubjectId = ref<number | ''>('')
const today = new Date().toISOString().slice(0, 10)
const dateFrom = ref('')
const dateTo = ref('')
const formError = ref('')
const types = computed(() => [
  { value: 'sick', label: __('Sick') },
  { value: 'family', label: __('Family') },
  { value: 'official', label: __('Official') },
  { value: 'other', label: __('Other') },
])
const typeLabel = (type: string) => types.value.find((option) => option.value === type)?.label ?? __('Other')
const onFile = (event: Event) => { attachment.value = (event.target as HTMLInputElement).files?.[0] ?? null }

const resetForm = () => {
  reason.value = ''
  excuseType.value = 'sick'
  attachment.value = null
  formError.value = ''
}

const openForm = (record: any) => {
  resetForm()
  advance.value = false
  selectedAttendance.value = record
  showForm.value = true
}

const openAdvance = async () => {
  resetForm()
  advance.value = true
  selectedAttendance.value = null
  classSubjectId.value = ''
  dateFrom.value = today
  dateTo.value = ''
  showForm.value = true
  if (!classSubjects.value.length) {
    try { classSubjects.value = await apiFetch('/student/class-subjects') as any[] } catch {}
  }
}

const submit = async () => {
  if (!reason.value.trim() || (!advance.value && !selectedAttendance.value)) return
  submitting.value = true
  formError.value = ''
  const body = new FormData()
  if (advance.value) {
    body.append('class_subject_id', String(classSubjectId.value))
    body.append('date_from', dateFrom.value)
    if (dateTo.value) body.append('date_to', dateTo.value)
  } else {
    body.append('attendance_id', String(selectedAttendance.value.id))
  }
  body.append('type', excuseType.value)
  body.append('reason', reason.value)
  if (attachment.value) body.append('attachment', attachment.value)
  try {
    await apiFetch('/student/excuse-requests', { method: 'POST', body, headers: { Accept: 'application/json' } })
    showForm.value = false
    successMsg.value = __('Excuse request submitted successfully.')
    await Promise.all([loadAbsences(), loadRequests()])
    setTimeout(() => { successMsg.value = '' }, 4000)
  } catch (error: any) {
    const errors = error?.data?.errors
    formError.value = (errors && (Object.values(errors)[0] as string[])[0]) || error?.data?.message || __('Something went wrong.')
  }
  submitting.value = false
}

const statusConfig: Record<string, string> = {
  pending:  'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
  approved: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
  rejected: 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
}

const { locale } = useI18n()
const dateLocale = computed(() => ({ en: 'en-US', km: 'km-KH', zh: 'zh-CN' } as Record<string, string>)[locale.value] ?? 'en-US')
const formatDate = (date: string) => date ? new Date(date).toLocaleDateString(dateLocale.value, { year: 'numeric', month: 'short', day: 'numeric' }) : '-'
const formatRange = (from: string, to?: string) =>
  !to || from?.slice(0, 10) === to?.slice(0, 10) ? formatDate(from) : `${formatDate(from)} – ${formatDate(to)}`
</script>
