<template>
  <div class="animate-fade-in">
    <div class="mb-7">
      <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-beltei-gold mb-1.5">{{ __('Account') }}</p>
      <h2 class="page-title text-[28px] sm:text-[32px]">{{ __('My Profile') }}</h2>
      <div class="gold-rule mt-3"></div>
      <p class="text-sm text-slate-500 mt-3">{{ __('Your personal and academic information') }}</p>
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
          <!-- Avatar with ring -->
          <div class="relative shrink-0">
            <div
              class="absolute inset-0 rounded-2xl"
              style="background: linear-gradient(135deg, #d4a017, #1e3a6e); padding: 2px; border-radius: 18px;"
            >
              <div class="w-full h-full rounded-2xl bg-white" style="border-radius: 16px;"></div>
            </div>
            <img
              v-if="profile.profile_photo"
              :src="`${storageBase}/${profile.profile_photo}`"
              class="relative h-20 w-20 rounded-2xl object-cover"
              style="border-radius: 16px;"
            />
            <div
              v-else
              class="relative h-20 w-20 rounded-2xl flex items-center justify-center text-white text-2xl font-extrabold"
              style="border-radius: 16px; background: linear-gradient(135deg, #1e3a6e, #2a4f8f);"
            >
              {{ profile.name?.charAt(0) }}
            </div>
            <!-- Online dot -->
            <span
              class="absolute bottom-0.5 right-0.5 h-3.5 w-3.5 rounded-full ring-2 ring-white"
              :class="status(profile.status || 'active').dot"
            ></span>
          </div>

          <div class="flex-1 min-w-0">
            <div class="flex items-start gap-3 flex-wrap">
              <h3 class="font-display text-[22px] font-semibold text-slate-900 leading-tight">{{ profile.name }}</h3>
              <span class="badge" :class="status(profile.status || 'active').pill">
                {{ __(({ active: 'Active', inactive: 'Inactive', graduated: 'Graduated', suspended: 'Suspended' } as Record<string, string>)[profile.status || 'active'] ?? 'Active') }}
              </span>
            </div>
            <p class="text-[13px] font-mono text-slate-400 mt-0.5">{{ profile.id_number || __('No ID assigned') }}</p>
            <p class="text-[13px] text-slate-500 mt-1">{{ profile.email }}</p>
          </div>
        </div>
      </div>

      <!-- Info grid -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5 stagger-children">

        <!-- Personal Info -->
        <div class="card p-6 animate-fade-in-up">
          <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-[0.14em] mb-4 flex items-center gap-2.5">
            <span class="section-tick"></span>
            {{ __('Personal Information') }}
          </h4>
          <dl class="space-y-0 divide-y divide-line">
            <div v-for="row in personalRows" :key="row.label" class="flex items-center justify-between py-3">
              <dt class="text-[13px] text-slate-500">{{ row.label }}</dt>
              <dd class="text-[13px] font-semibold text-slate-800 text-right max-w-[220px] truncate" :class="row.capitalize ? 'capitalize' : ''">
                {{ row.value }}
              </dd>
            </div>
          </dl>
        </div>

        <!-- Academic Info -->
        <div class="card p-6 animate-fade-in-up">
          <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-[0.14em] mb-4 flex items-center gap-2.5">
            <span class="inline-block w-2.5 h-2.5 rounded-[3px] shrink-0 bg-emerald-500" style="box-shadow:0 0 0 3px rgba(16,185,129,0.12);"></span>
            {{ __('Academic Information') }}
          </h4>
          <dl class="space-y-0 divide-y divide-line">
            <div v-for="row in academicRows" :key="row.label" class="flex items-center justify-between py-3">
              <dt class="text-[13px] text-slate-500">{{ row.label }}</dt>
              <dd class="text-[13px] font-semibold text-slate-800 text-right max-w-[220px] truncate">
                {{ row.value }}
              </dd>
            </div>
          </dl>
        </div>
      </div>

      <!-- Enrolled Classes -->
      <div class="card overflow-hidden animate-fade-in-up">
        <div class="section-head">
          <span class="section-tick"></span>
          <h3 class="section-title">{{ __('Enrolled Classes') }}</h3>
        </div>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{{ __('Class') }}</TableHead>
              <TableHead>{{ __('Section') }}</TableHead>
              <TableHead>{{ __('Academic Year') }}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow v-for="enrolledClass in profile.enrolled_classes" :key="enrolledClass.id">
              <TableCell class="font-semibold text-slate-900">{{ enrolledClass.name }}</TableCell>
              <TableCell>{{ enrolledClass.section || '-' }}</TableCell>
              <TableCell>
                <span class="badge badge-neutral">{{ enrolledClass.academic_year?.name ?? enrolledClass.academic_year }}</span>
              </TableCell>
            </TableRow>
            <TableRow v-if="!profile.enrolled_classes?.length">
              <TableCell colspan="3" class="text-center py-8 text-slate-400">{{ __('Not enrolled in any classes.') }}</TableCell>
            </TableRow>
          </TableBody>
        </Table>
      </div>

      </div>

      <AccountSettings v-if="active === 'profile'" role="student" section="profile" :profile="profile" @updated="(updatedUser) => Object.assign(profile, updatedUser)" />
      <AccountSettings v-if="active === 'password'" role="student" section="password" :profile="profile" />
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

onMounted(async () => {
  try { profile.value = await apiFetch('/student/profile') } catch {}
  loading.value = false
})

const { locale } = useI18n()
const dateLocale = computed(() => ({ en: 'en-US', km: 'km-KH', zh: 'zh-CN' } as Record<string, string>)[locale.value] ?? 'en-US')
const formatDate = (date: string) => date
  ? new Date(date).toLocaleDateString(dateLocale.value, { year: 'numeric', month: 'long', day: 'numeric' })
  : '-'

const statusStyles: Record<string, { pill: string; dot: string }> = {
  active:    { pill: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200', dot: 'bg-emerald-400' },
  inactive:  { pill: 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',      dot: 'bg-slate-400' },
  graduated: { pill: 'bg-sky-50 text-sky-700 ring-1 ring-sky-200',             dot: 'bg-sky-400' },
  suspended: { pill: 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',          dot: 'bg-rose-400' },
}

const status = (status: string) => statusStyles[status] ?? statusStyles.active

const personalRows = computed(() => [
  { label: __('Phone'),   value: profile.value?.phone || '-' },
  { label: __('Gender'),  value: profile.value?.gender_label || '-' },
  { label: __('Date of Birth'),     value: formatDate(profile.value?.date_of_birth) },
  { label: __('Address'), value: profile.value?.address || '-' },
])

const academicRows = computed(() => [
  { label: __('Year Level'),       value: profile.value?.year_level_label || '-' },
  { label: __('Enrollment Date'),  value: formatDate(profile.value?.enrollment_date) },
  { label: __('Guardian Name'),    value: profile.value?.guardian_name || '-' },
  { label: __('Guardian Phone'),   value: profile.value?.guardian_phone || '-' },
])
</script>
