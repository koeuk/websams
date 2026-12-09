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
          <TableRow v-for="r in requests" :key="r.id">
            <TableCell class="font-semibold text-slate-900">{{ r.student?.name }}</TableCell>
            <TableCell class="text-slate-500">{{ formatDate(r.attendance?.date) }}</TableCell>
            <TableCell>
              <span class="font-medium text-slate-700">{{ r.attendance?.class_subject?.school_class?.name }}</span>
              <span class="text-slate-400"> · {{ r.attendance?.class_subject?.subject?.name }}</span>
            </TableCell>
            <TableCell class="max-w-[180px] truncate text-slate-500">{{ r.reason }}</TableCell>
            <TableCell><span class="badge" :class="statusConfig[r.status]">{{ __(statusLabel(r.status)) }}</span></TableCell>
            <TableCell class="text-right">
              <RowActions v-if="r.status === 'pending'" :items="rowActions(r)" />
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
    <Dialog :open="!!reviewing" @update:open="(v) => !v && (reviewing = null)">
      <DialogContent class="max-w-md">
        <DialogHeader>
          <DialogTitle>{{ __('Review') }}</DialogTitle>
          <DialogDescription>{{ reviewing?.student?.name }} — {{ formatDate(reviewing?.attendance?.date) }}</DialogDescription>
        </DialogHeader>
        <div class="bg-slate-50 rounded-xl p-4 text-[13px] text-slate-700">{{ reviewing?.reason }}</div>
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
const goToPage = (p: number) => { page.value = p; load(false) }

// spinner only for the first load and tab changes, not while typing or paging
const load = async (spinner = true) => {
  if (spinner) loading.value = true
  const params = new URLSearchParams({ 'filter[status]': filter.value, page: String(page.value) })
  if (search.value.trim()) params.set('filter[search]', search.value.trim())
  try { data.value = await apiFetch(`/teacher/excuse-requests?${params}`) } catch {}
  loading.value = false
}

const requests = computed(() => data.value?.data ?? [])


const openReview = (r: any) => { reviewing.value = r; reviewNote.value = '' }

const quickReview = (r: any, status: 'approved' | 'rejected') => {
  reviewing.value = r
  reviewNote.value = ''
  submitReview(status)
}

const rowActions = (r: any) => [
  { label: __('Review'),  icon: Eye,   onSelect: () => openReview(r) },
  { label: __('Approve'), icon: Check, iconClass: 'text-emerald-500', disabled: submitting.value, onSelect: () => quickReview(r, 'approved') },
  { label: __('Reject'),  icon: X,     danger: true, disabled: submitting.value, onSelect: () => quickReview(r, 'rejected') },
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

const statusLabel = (s: string) => ({ pending: 'Pending', approved: 'Approved', rejected: 'Rejected' } as Record<string, string>)[s] ?? s

const { locale } = useI18n()
const dateLocale = computed(() => ({ en: 'en-US', km: 'km-KH', zh: 'zh-CN' } as Record<string, string>)[locale.value] ?? 'en-US')
const formatDate = (d: string) => d ? new Date(d).toLocaleDateString(dateLocale.value, { year: 'numeric', month: 'short', day: 'numeric' }) : '-'
</script>
