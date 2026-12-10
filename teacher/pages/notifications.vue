<template>
  <div class="animate-fade-in">
    <div class="flex items-center justify-between mb-7">
      <div>
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Notifications') }}</h2>
        <p class="text-sm text-slate-500 mt-1">{{ __('Stay updated with system alerts') }}</p>
      </div>
      <Button v-if="unreadCount" variant="outline" @click="markAllRead">
        {{ __('Mark read') }}
      </Button>
    </div>

    <div v-if="loading" class="card p-12 text-center text-slate-400 text-sm">{{ __('Loading...') }}</div>

    <div v-else class="card overflow-hidden">
      <Empty v-if="!notifications.length" class="border-0 rounded-none">
        <EmptyHeader>
          <EmptyMedia variant="icon"><Bell class="w-6 h-6" /></EmptyMedia>
          <EmptyTitle>{{ __('No notifications') }}</EmptyTitle>
          <EmptyDescription>{{ __("You're all caught up.") }}</EmptyDescription>
        </EmptyHeader>
      </Empty>
      <div
        v-for="notification in notifications" :key="notification.id"
        class="flex items-start gap-4 px-5 py-4 border-b border-slate-50 last:border-0 cursor-pointer hover:bg-slate-50/70 transition-colors"
        :class="!notification.is_read ? 'bg-blue-50/30' : ''"
        @click="markRead(notification)"
      >
        <div class="shrink-0 mt-0.5">
          <span class="w-2 h-2 rounded-full mt-1.5 block" :class="notification.is_read ? 'bg-slate-200' : 'bg-blue-500'"></span>
        </div>
        <div class="flex-1 min-w-0">
          <p v-if="notification.title" class="text-[13px] text-slate-900 font-semibold leading-snug">{{ notification.title }}</p>
          <p class="text-[13px] text-slate-800 font-medium leading-snug">{{ notification.message }}</p>
          <p class="text-[11px] text-slate-400 mt-1">
            {{ formatDate(notification.created_at) }}
            <NuxtLink v-if="notification.link_url" :to="notification.link_url" class="ml-2 font-semibold text-blue-600 hover:underline" @click.stop="markRead(notification)">{{ __('Open') }} →</NuxtLink>
          </p>
        </div>
        <span v-if="notification.type" class="badge shrink-0" :class="typeConfig[notification.type] ?? typeConfig.info">{{ __(typeLabels[notification.type] ?? notification.type) }}</span>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Bell } from 'lucide-vue-next'

definePageMeta({ middleware: 'auth' })

const { apiFetch } = useApi()
const data = ref<any>({ data: [] })
const loading = ref(true)

onMounted(async () => {
  try { data.value = await apiFetch('/teacher/notifications') } catch {}
  loading.value = false
})

const notifications = computed(() => data.value?.data ?? [])
const unreadCount = computed(() => notifications.value.filter((notification: any) => !notification.is_read).length)

const markRead = async (notification: any) => {
  if (notification.is_read) return
  try {
    await apiFetch(`/teacher/notifications/${notification.id}/read`, { method: 'PUT' })
    notification.is_read = true
  } catch {}
}

const markAllRead = async () => {
  try {
    await apiFetch('/teacher/notifications/read-all', { method: 'POST' })
    notifications.value.forEach((notification: any) => { notification.is_read = true })
  } catch {}
}

const typeConfig: Record<string, string> = {
  absent:  'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
  late:    'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
  excused: 'bg-sky-50 text-sky-700 ring-1 ring-sky-200',
  info:    'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
  attendance_warning: 'bg-amber-50 text-amber-800 ring-1 ring-amber-300',
  attendance_at_risk: 'bg-rose-100 text-rose-800 ring-1 ring-rose-300',
}

const typeLabels: Record<string, string> = {
  absence: 'Absence', absent: 'Absence', late: 'Late', excused: 'Excused', general: 'General', info: 'Info',
  attendance_warning: 'Attendance warning', attendance_at_risk: 'Below minimum',
  schedule_cancelled: 'Class cancelled', schedule_makeup: 'Make-up class',
}

const { locale } = useI18n()
const dateLocale = computed(() => ({ en: 'en-US', km: 'km-KH', zh: 'zh-CN' } as Record<string, string>)[locale.value] ?? 'en-US')
const formatDate = (date: string) => date ? new Date(date).toLocaleDateString(dateLocale.value, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : ''
</script>
