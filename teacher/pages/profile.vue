<template>
  <div class="animate-fade-in">
    <div class="mb-7">
      <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('My Profile') }}</h2>
      <p class="text-sm text-slate-500 mt-1">{{ __('Your personal and teaching information') }}</p>
    </div>

    <div v-if="loading" class="card p-12 text-center text-slate-400 text-sm">{{ __('Loading...') }}</div>

    <div v-else-if="profile" class="grid grid-cols-12 gap-6">
      <!-- Section nav -->
      <aside class="col-span-12 md:col-span-3">
        <nav class="card p-2 md:sticky md:top-24" :aria-label="__('Profile sections')">
          <button
            v-for="section in sections"
            :key="section.key"
            type="button"
            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium transition-colors text-left cursor-pointer"
            :class="active === section.key ? 'bg-[#162d56] text-white' : 'text-slate-600 hover:bg-slate-50'"
            :aria-current="active === section.key ? 'page' : undefined"
            @click="setSection(section.key)"
          >
            <component :is="section.icon" class="w-4 h-4 shrink-0" aria-hidden="true" />
            {{ section.label }}
          </button>
        </nav>
      </aside>

      <div class="col-span-12 md:col-span-9 min-w-0">
      <div v-show="active === 'overview'">
      <!-- Hero card -->
      <div class="card p-6 mb-5 animate-fade-in-up">
        <div class="flex items-center gap-5">
          <div class="relative shrink-0">
            <div class="absolute inset-0 rounded-2xl" style="background: linear-gradient(135deg, #d4a017, #1e3a6e); padding: 2px; border-radius: 18px;">
              <div class="w-full h-full rounded-2xl bg-white" style="border-radius: 16px;"></div>
            </div>
            <img v-if="profile.profile_photo" :src="`${storageBase}/${profile.profile_photo}`" class="relative h-20 w-20 rounded-2xl object-cover" style="border-radius: 16px;" />
            <div v-else class="relative h-20 w-20 rounded-2xl flex items-center justify-center text-white text-2xl font-extrabold" style="border-radius: 16px; background: linear-gradient(135deg, #1e3a6e, #2a4f8f);">
              {{ profile.name?.charAt(0) }}
            </div>
          </div>
          <div class="flex-1 min-w-0">
            <h3 class="text-xl font-bold text-slate-900 leading-tight">{{ profile.name }}</h3>
            <p class="text-[13px] text-slate-500 mt-0.5">{{ profile.email }}</p>
            <p class="text-[13px] font-mono text-slate-400 mt-0.5">{{ profile.id_number || __('No ID assigned') }}</p>
            <span v-if="profile.department" class="inline-block mt-2 badge bg-blue-50 text-blue-700 ring-1 ring-blue-200">
              {{ profile.department }}
            </span>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5 stagger-children">
        <!-- Personal Info -->
        <div class="card p-6 animate-fade-in-up">
          <h4 class="text-[11px] font-semibold text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-beltei-gold"></span>
            {{ __('Personal Information') }}
          </h4>
          <dl class="space-y-0 divide-y divide-slate-50">
            <div v-for="row in personalRows" :key="row.label" class="flex items-center justify-between py-3">
              <dt class="text-[13px] text-slate-500">{{ row.label }}</dt>
              <dd class="text-[13px] font-semibold text-slate-800 text-right max-w-[220px] truncate" :class="row.capitalize ? 'capitalize' : ''">{{ row.value }}</dd>
            </div>
          </dl>
        </div>

        <!-- Teaching Info -->
        <div class="card p-6 animate-fade-in-up">
          <h4 class="text-[11px] font-semibold text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
            {{ __('Teaching Information') }}
          </h4>
          <dl class="space-y-0 divide-y divide-slate-50">
            <div v-for="row in teachingRows" :key="row.label" class="flex items-center justify-between py-3">
              <dt class="text-[13px] text-slate-500">{{ row.label }}</dt>
              <dd class="text-[13px] font-semibold text-slate-800 text-right max-w-[220px] truncate">{{ row.value }}</dd>
            </div>
          </dl>
        </div>
      </div>

      <!-- Teaching Classes -->
      <div class="card overflow-hidden animate-fade-in-up">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2">
          <span class="w-1.5 h-1.5 rounded-full" style="background:#d4a017;"></span>
          <h3 class="text-sm font-semibold text-slate-900 uppercase tracking-wider">{{ __('Teaching Classes') }}</h3>
        </div>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{{ __('Class') }}</TableHead>
              <TableHead>{{ __('Subject') }}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow v-for="teachingClass in profile.teaching_classes" :key="teachingClass.id">
              <TableCell class="font-semibold text-slate-900">{{ teachingClass.class_name || '-' }}</TableCell>
              <TableCell class="text-slate-600">{{ teachingClass.subject_name || '-' }}</TableCell>
            </TableRow>
            <TableRow v-if="!profile.teaching_classes?.length">
              <TableCell colspan="2" class="text-center py-8 text-slate-400">{{ __('No classes assigned.') }}</TableCell>
            </TableRow>
          </TableBody>
        </Table>
      </div>

      </div>

      <AccountSettings v-if="active === 'profile'" role="teacher" section="profile" :profile="profile" @updated="(updatedUser) => Object.assign(profile, updatedUser)" />
      <AccountSettings v-if="active === 'password'" role="teacher" section="password" :profile="profile" />
      <TelegramConnect v-if="active === 'telegram'" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { IdCard, KeyRound, Send, UserPen } from 'lucide-vue-next'

definePageMeta({ middleware: 'auth' })

// Section nav (Overview / Edit Profile / Change Password), kept in ?section=
const route = useRoute()
const router = useRouter()
const sections = computed(() => [
  { key: 'overview', label: __('Overview'),        icon: IdCard },
  { key: 'profile',  label: __('Edit Profile'),    icon: UserPen },
  { key: 'password', label: __('Change Password'), icon: KeyRound },
  { key: 'telegram', label: __('Telegram'),        icon: Send },
])
const active = computed(() => {
  const s = route.query.section as string
  return ['overview', 'profile', 'password', 'telegram'].includes(s) ? s : 'overview'
})
const setSection = (key: string) => router.replace({ query: { ...route.query, section: key } })

const config = useRuntimeConfig()
const storageBase = (config.public.apiBase as string).replace(/\/api\/?$/, '/storage')

const { apiFetch } = useApi()
const profile = ref<any>(null)
const loading = ref(true)

const { locale } = useI18n()
const dateLocale = computed(() => ({ en: 'en-US', km: 'km-KH', zh: 'zh-CN' } as Record<string, string>)[locale.value] ?? 'en-US')

onMounted(async () => {
  try { profile.value = await apiFetch('/teacher/profile') } catch {}
  loading.value = false
})

const formatDate = (date: string) => date
  ? new Date(date).toLocaleDateString(dateLocale.value, { year: 'numeric', month: 'long', day: 'numeric' })
  : '-'

const personalRows = computed(() => [
  { label: __('Phone'),         value: profile.value?.phone || '-' },
  { label: __('Gender'),        value: profile.value?.gender_label || '-' },
  { label: __('Date of Birth'), value: formatDate(profile.value?.date_of_birth) },
  { label: __('Address'),       value: profile.value?.address || '-' },
])

const teachingRows = computed(() => [
  { label: __('Department'),    value: profile.value?.department || '-' },
  { label: __('Qualification'), value: profile.value?.qualification || '-' },
  { label: __('Hire Date'),     value: formatDate(profile.value?.hire_date) },
])
</script>
