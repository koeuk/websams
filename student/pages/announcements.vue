<template>
  <div class="animate-fade-in">
    <div class="mb-7">
      <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-beltei-gold mb-1.5">{{ __('Bulletin') }}</p>
      <h2 class="page-title text-[28px] sm:text-[32px]">{{ __('Announcements') }}</h2>
      <div class="gold-rule mt-3"></div>
      <p class="text-sm text-slate-500 mt-3">{{ __('Important updates from your teachers') }}</p>
    </div>

    <div v-if="loading" class="card p-12 text-center text-slate-400 text-sm">{{ __('Loading...') }}</div>

    <template v-else>
      <div v-if="!announcements.length" class="card overflow-hidden">
        <Empty class="border-0 rounded-none">
          <EmptyHeader>
            <EmptyMedia variant="icon"><Megaphone class="w-6 h-6" /></EmptyMedia>
            <EmptyTitle>{{ __('No announcements yet') }}</EmptyTitle>
            <EmptyDescription>{{ __('Check back later for updates from your teachers.') }}</EmptyDescription>
          </EmptyHeader>
        </Empty>
      </div>

      <div class="space-y-4 stagger-children">
        <div
          v-for="announcement in announcements" :key="announcement.id"
          class="card card-hover p-5 pl-6 cursor-pointer animate-fade-in-up overflow-hidden"
          @click="expanded = expanded === announcement.id ? null : announcement.id"
        >
          <span class="absolute left-0 top-0 bottom-0 w-1" style="background: linear-gradient(180deg, #d8b53a, #a8870f);"></span>
          <div class="flex items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-2 mb-1 flex-wrap">
                <span v-if="announcement.is_pinned" :title="__('Pinned')">📌</span>
                <h3 class="font-display text-[16px] font-semibold text-slate-900">{{ announcement.title }}</h3>
                <span class="badge" :class="audienceConfig[announcement.audience] ?? ''">{{ __(announcement.audience) }}</span>
              </div>
              <p class="text-[12px] text-slate-400">
                {{ announcement.author?.name }} · {{ formatDate(announcement.published_at) }}
                <span v-if="announcement.school_class"> · {{ announcement.school_class?.name }}</span>
              </p>
              <div v-if="expanded !== announcement.id" class="text-[13px] text-slate-500 mt-2 line-clamp-2 prose prose-sm max-w-none" v-html="announcement.body"></div>
              <div v-else class="text-[13px] text-slate-600 mt-2 prose prose-sm max-w-none" v-html="announcement.body"></div>
              <a v-if="announcement.attachment_url" :href="announcement.attachment_url" target="_blank" rel="noopener" class="inline-block mt-2 text-[12px] font-medium text-emerald-700 hover:underline" @click.stop>📎 {{ __('Attachment') }}</a>
            </div>
            <svg
              class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
              :class="expanded === announcement.id ? 'rotate-180' : ''"
              fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
            ><path d="M19 9l-7 7-7-7"/></svg>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Megaphone } from 'lucide-vue-next'

definePageMeta({ middleware: 'auth' })

const { apiFetch } = useApi()
const data = ref<any>({ data: [] })
const loading = ref(true)
const expanded = ref<number | null>(null)

onMounted(async () => {
  try { data.value = await apiFetch('/student/announcements') } catch {}
  loading.value = false
})

const announcements = computed(() => data.value?.data ?? [])

const audienceConfig: Record<string, string> = {
  all:      'bg-violet-50 text-violet-700 ring-1 ring-violet-200',
  students: 'bg-sky-50 text-sky-700 ring-1 ring-sky-200',
  teachers: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
}

const { locale } = useI18n()
const dateLocale = computed(() => ({ en: 'en-US', km: 'km-KH', zh: 'zh-CN' } as Record<string, string>)[locale.value] ?? 'en-US')
const formatDate = (date: string) => date
  ? new Date(date).toLocaleDateString(dateLocale.value, { year: 'numeric', month: 'long', day: 'numeric' })
  : ''
</script>
