<template>
  <div class="animate-fade-in">
    <div class="mb-7">
      <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Excuse Requests') }}</h2>
      <p class="text-sm text-slate-500 mt-1">{{ __('Review and approve student excuse requests') }}</p>
    </div>

    <!-- Filter tabs -->
    <div class="card overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/40 flex flex-wrap items-center gap-1">
        <button
          v-for="tab in tabs" :key="tab.value"
          @click="filter = tab.value; page = 1; load()"
          class="cursor-pointer px-4 py-1.5 rounded-lg text-[13px] font-medium transition-colors"
          :class="filter === tab.value ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-700'"
        >{{ __(tab.label) }}</button>
        <Input v-model="search" type="text" :placeholder="__('Search student, class or reason...')" class="ml-auto h-8 w-64 text-[13px]" />
      </div>

      <div v-if="loading" class="p-12 text-center text-slate-400 text-sm">{{ __('Loading...') }}</div>

      <template v-else>
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>{{ __('Student') }}</TableHead>
            <TableHead>{{ __('Date') }}</TableHead>
            <TableHead>{{ __('Class') }} / {{ __('Subject') }}</TableHead>
            <TableHead>{{ __('Reason') }}</TableHead>
            <TableHead>{{ __('Status') }}</TableHead>
            <TableHead class="text-right">{{ __('Actions') }}</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <TableRow v-for="request in requests" :key="request.id">
            <TableCell class="font-semibold text-slate-900">{{ request.student?.name }}</TableCell>
            <TableCell class="text-slate-500 whitespace-nowrap">
              {{ formatRange(request.date_from ?? request.attendance?.date, request.date_to) }}
              <span v-if="!request.attendance_id" class="block text-[11px] text-sky-600">{{ __('In advance') }}</span>
            </TableCell>
            <TableCell>
              <span class="font-medium text-slate-700">{{ classSubjectOf(request)?.school_class?.name }}</span>
              <span class="text-slate-400"> · {{ classSubjectOf(request)?.subject?.name }}</span>
            </TableCell>
            <TableCell class="max-w-[200px] text-slate-500">
              <span class="badge bg-slate-100 text-slate-600 mr-1">{{ typeLabel(request.type) }}</span>
              <span class="truncate">{{ request.reason }}</span>
              <a v-if="request.attachment_url" :href="request.attachment_url" target="_blank" rel="noopener" class="block text-[12px] text-blue-600 hover:underline">📎 {{ __('Attachment') }}</a>
            </TableCell>
            <TableCell><span class="badge" :class="statusConfig[request.status]">{{ __(statusLabel(request.status)) }}</span></TableCell>
            <TableCell class="text-right">
              <RowActions v-if="request.status === 'pending'" :items="rowActions(request)" />
              <span v-else class="text-slate-400 text-[12px]">—</span>
            </TableCell>
          </TableRow>
          <TableRow v-if="!requests.length">
            <TableCell colspan="6" class="p-0">
              <Empty class="border-0 rounded-none">
                <EmptyHeader>
                  <EmptyMedia variant="icon"><FileText class="w-6 h-6" /></EmptyMedia>
                  <EmptyTitle>{{ __('No pending requests') }}</EmptyTitle>
                  <EmptyDescription>{{ __('All caught up.') }}</EmptyDescription>
                </EmptyHeader>
              </Empty>
            </TableCell>
          </TableRow>
        </TableBody>
      </Table>
      <AppPager :meta="data" @change="goToPage" />
      </template>
    </div>

    <!-- Review dialog -->
    <Dialog :open="!!reviewing" @update:open="(isOpen) => !isOpen && (reviewing = null)">
      <DialogContent class="max-w-md">
        <DialogHeader>
          <DialogTitle>{{ __('Review') }}</DialogTitle>
          <DialogDescription>
            {{ reviewing?.student?.name }} — {{ formatRange(reviewing?.date_from ?? reviewing?.attendance?.date, reviewing?.date_to) }}
            · {{ typeLabel(reviewing?.type) }}
          </DialogDescription>
        </DialogHeader>
        <div class="bg-slate-50 rounded-xl p-4 text-[13px] text-slate-700">
          {{ reviewing?.reason }}
          <a v-if="reviewing?.attachment_url" :href="reviewing.attachment_url" target="_blank" rel="noopener" class="block mt-2 text-blue-600 hover:underline">📎 {{ __('Open attachment') }}</a>
        </div>
        <p v-if="reviewing && !reviewing.attendance_id" class="text-[12px] text-slate-500">
          {{ __('Approving marks any absence in this date range as excused, including ones you record later.') }}
        </p>
        <div class="space-y-1.5">
          <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('Note') }}</Label>
          <RichTextEditor v-model="reviewNote" :placeholder="__('Add a note...')" />
        </div>
        <DialogFooter class="gap-2">
          <Button variant="outline" @click="reviewing = null">{{ __('Cancel') }}</Button>
          <Button variant="destructive" :disabled="submitting" @click="submitReview('rejected')">{{ __('Reject') }}</Button>
          <Button :disabled="submitting" @click="submitReview('approved')">{{ __('Approve') }}</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Check, Eye, FileText, X } from 'lucide-vue-next'

definePageMeta({ middleware: 'auth' })

const { apiFetch } = useApi()
const data = ref<any>({ data: [] })
const loading = ref(true)
const filter = ref('pending')

const reviewing = ref<any>(null)
const reviewNote = ref('')
const submitting = ref(false)

onMounted(async () => { await load() })

const page = ref(1)
const search = useDebouncedSearch(() => { page.value = 1; load(false) })
const goToPage = (pageNumber: number) => { page.value = pageNumber; load(false) }

// spinner only for the first load and tab changes, not while typing or paging
const load = async (spinner = true) => {
  if (spinner) loading.value = true
  const params = new URLSearchParams({ 'filter[status]': filter.value, page: String(page.value) })
  if (search.value.trim()) params.set('filter[search]', search.value.trim())
  try { data.value = await apiFetch(`/teacher/excuse-requests?${params}`) } catch {}
  loading.value = false
}

const requests = computed(() => data.value?.data ?? [])


const openReview = (request: any) => { reviewing.value = request; reviewNote.value = '' }

const quickReview = (request: any, status: 'approved' | 'rejected') => {
  reviewing.value = request
  reviewNote.value = ''
  submitReview(status)
}

const rowActions = (request: any) => [
  { label: __('Review'),  icon: Eye,   onSelect: () => openReview(request) },
  { label: __('Approve'), icon: Check, iconClass: 'text-emerald-500', disabled: submitting.value, onSelect: () => quickReview(request, 'approved') },
  { label: __('Reject'),  icon: X,     danger: true, disabled: submitting.value, onSelect: () => quickReview(request, 'rejected') },
]

const submitReview = async (status: 'approved' | 'rejected') => {
  if (!reviewing.value) return
  submitting.value = true
  try {
    await apiFetch(`/teacher/excuse-requests/${reviewing.value.id}/review`, {
      method: 'PUT',
      body: { status, reviewer_note: reviewNote.value },
    })
    reviewing.value = null
    await load()
  } catch {}
  submitting.value = false
}

const statusConfig: Record<string, string> = {
  pending:  'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
  approved: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
  rejected: 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
}

const tabs = [
  { value: 'pending',  label: 'Pending' },
  { value: 'approved', label: 'Approved' },
  { value: 'rejected', label: 'Rejected' },
]

const statusLabel = (status: string) => ({ pending: 'Pending', approved: 'Approved', rejected: 'Rejected' } as Record<string, string>)[status] ?? status

const { locale } = useI18n()
const dateLocale = computed(() => ({ en: 'en-US', km: 'km-KH', zh: 'zh-CN' } as Record<string, string>)[locale.value] ?? 'en-US')
const formatDate = (date: string) => date ? new Date(date).toLocaleDateString(dateLocale.value, { year: 'numeric', month: 'short', day: 'numeric' }) : '-'
const formatRange = (from: string, to?: string) =>
  !to || from?.slice(0, 10) === to?.slice(0, 10) ? formatDate(from) : `${formatDate(from)} – ${formatDate(to)}`
const classSubjectOf = (request: any) => request.class_subject ?? request.attendance?.class_subject
const typeLabel = (type?: string) =>
  ({ sick: __('Sick'), family: __('Family'), official: __('Official'), other: __('Other') } as Record<string, string>)[type ?? 'other'] ?? __('Other')
</script>
