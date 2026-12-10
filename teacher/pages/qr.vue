<template>
  <div class="animate-fade-in">
    <div class="mb-7">
      <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('QR Attendance Session') }}</h2>
      <p class="text-sm text-slate-500 mt-1">{{ __('Generate a token for your students to mark attendance') }}</p>
    </div>

    <div v-if="loading" class="card p-12 text-center text-slate-400 text-sm">{{ __('Loading...') }}</div>

    <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Config card -->
      <div class="card p-6 animate-fade-in-up">
        <h3 class="text-sm font-semibold text-slate-900 uppercase tracking-wider mb-5">{{ __('Generate Session') }}</h3>
        <div class="space-y-4">
          <div class="space-y-1.5">
            <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('Class') }} / {{ __('Subject') }}</Label>
            <AppCombobox
              v-model="selectedClass"
              :options="classOptions"
              :placeholder="__('Select a class...')"
              :search-placeholder="__('Search class...')"
              class="w-full"
            />
          </div>
          <div class="space-y-1.5">
            <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('Date') }}</Label>
            <AppDatePicker v-model="selectedDate" class="w-full" />
          </div>
          <div class="space-y-1.5">
            <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('Time Slot') }}</Label>
            <AppCombobox
              v-model="selectedSlot"
              :options="timeSlotOptions"
              :placeholder="__('None')"
              :search-placeholder="__('Search time slot...')"
              class="w-full"
            />
          </div>
          <div class="space-y-1.5">
            <Label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('Duration') }} ({{ __('minutes') }})</Label>
            <Input v-model.number="duration" type="number" min="5" max="1440" class="w-full" />
          </div>

          <!-- Anti-cheating options -->
          <div class="rounded-xl border border-slate-200 p-4 space-y-4">
            <p class="text-[12px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('Security') }}</p>
            <div class="space-y-1.5">
              <Label class="text-[13px] text-slate-700">{{ __('Change code every') }}</Label>
              <AppCombobox v-model="rotate" :options="rotateOptions" class="w-full" />
              <p class="text-[11px] text-slate-400">{{ __('A changing code stops students from sending a photo of it to friends who are not in class.') }}</p>
            </div>
            <div class="space-y-2">
              <label class="flex items-center gap-2.5 text-[13px] text-slate-700 cursor-pointer select-none">
                <input v-model="useLocation" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-slate-900" @change="useLocation && captureLocation()" />
                {{ __('Students must be near me') }}
              </label>
              <div v-if="useLocation" class="pl-6 space-y-2">
                <div class="flex items-center gap-2">
                  <Input v-model.number="radius" type="number" min="10" max="5000" class="w-28" />
                  <span class="text-[13px] text-slate-500">{{ __('metres') }}</span>
                </div>
                <p class="text-[11px]" :class="location ? 'text-emerald-600' : locationError ? 'text-rose-600' : 'text-slate-400'">
                  {{ location ? __('Location captured (±{m} m)', { m: Math.round(location.accuracy) }) : locationError || __('Getting your location…') }}
                </p>
              </div>
            </div>
            <div class="space-y-1.5">
              <Label class="text-[13px] text-slate-700">{{ __('Late after (minutes)') }}</Label>
              <Input v-model.number="lateAfter" type="number" min="0" max="240" :placeholder="__('Use system default')" class="w-full" />
            </div>
          </div>
          <Button
            @click="generate"
            :disabled="!selectedClass || generating || (useLocation && !location)"
            class="w-full justify-center py-3 h-auto text-[14px] mt-2 flex items-center gap-2"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="5" height="5"/><rect x="16" y="3" width="5" height="5"/><rect x="3" y="16" width="5" height="5"/></svg>
            {{ generating ? __('Saving...') : __('Generate Session') }}
          </Button>
        </div>
      </div>

      <!-- QR display card -->
      <div class="card p-6 animate-fade-in-up flex flex-col items-center justify-center min-h-[320px]">
        <template v-if="activeSession">
          <div class="text-center mb-4">
            <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 mb-2">{{ __('Active Session') }} · {{ expiresIn }}</span>
            <p class="text-[12px] text-slate-400">{{ __('Show this to your students') }}</p>
          </div>
          <!-- QR rendered via external service using token-based URL -->
          <img
            :src="`https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=${encodeURIComponent(qrUrl)}`"
            alt="QR Code"
            class="rounded-xl shadow-lg mb-4 w-52 h-52"
          />
          <template v-if="isRotating">
            <p class="font-mono text-4xl font-bold tracking-[0.3em] text-slate-900 mb-2">{{ activeSession.code }}</p>
            <div class="w-52 h-1.5 rounded-full bg-slate-100 overflow-hidden mb-1">
              <div class="h-full bg-[#d4a017] transition-[width] duration-1000 ease-linear" :style="{ width: `${(secondsLeft / activeSession.rotate_seconds) * 100}%` }"></div>
            </div>
            <p class="text-[11px] text-slate-400 mb-4">{{ __('New code in {s}s', { s: secondsLeft }) }}</p>
          </template>
          <p v-else class="text-[11px] font-mono text-slate-400 text-center break-all px-4 mb-4">{{ activeSession.token }}</p>
          <p v-if="activeSession.radius_m" class="text-[12px] text-slate-500 mb-4">📍 {{ __('Within {m} m of this location', { m: activeSession.radius_m }) }}</p>
          <Button variant="outline" @click="deactivate" class="text-rose-600 hover:text-rose-700 hover:bg-rose-50">
            {{ __('End Session') }}
          </Button>
        </template>
        <template v-else>
          <div class="text-center text-slate-400">
            <svg class="w-16 h-16 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><rect x="3" y="3" width="5" height="5"/><rect x="16" y="3" width="5" height="5"/><rect x="3" y="16" width="5" height="5"/></svg>
            <p class="text-sm">{{ __('No active session.') }}</p>
            <p class="text-[12px] mt-1">{{ __('Configure and generate a token to share with your students.') }}</p>
          </div>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'

definePageMeta({ middleware: 'auth' })

const { apiFetch } = useApi()
const classes = ref<any[]>([])
const timeSlots = ref<any[]>([])
const loading = ref(true)

const selectedClass = ref('')
const selectedSlot = ref('')
const selectedDate = ref(new Date().toISOString().split('T')[0])
const duration = ref(15)
const generating = ref(false)
const activeSession = ref<any>(null)

// Security options
const rotate = ref('30')
const rotateOptions = [
  { value: '0', label: __('Never (one fixed token)') },
  { value: '15', label: __('15 seconds') },
  { value: '30', label: __('30 seconds') },
  { value: '60', label: __('1 minute') },
  { value: '120', label: __('2 minutes') },
]
const useLocation = ref(false)
const radius = ref(100)
const lateAfter = ref<number | null>(null)
const location = ref<{ latitude: number; longitude: number; accuracy: number } | null>(null)
const locationError = ref('')

const captureLocation = () => {
  locationError.value = ''
  if (!navigator.geolocation) { locationError.value = __('Location is not supported on this device.'); return }
  navigator.geolocation.getCurrentPosition(
    (position) => { location.value = { latitude: position.coords.latitude, longitude: position.coords.longitude, accuracy: position.coords.accuracy } },
    () => { locationError.value = __('Could not get your location. Allow location access and try again.') },
    { enableHighAccuracy: true, timeout: 15000 },
  )
}

// Ticker: refreshes the countdowns and fetches a new code when it rotates
const now = ref(Date.now())
const isRotating = computed(() => (activeSession.value?.rotate_seconds ?? 0) > 0)
const secondsLeft = ref(0)
let timer: ReturnType<typeof setInterval> | null = null
const refreshCode = async () => {
  if (!activeSession.value) return
  try {
    const s: any = await apiFetch(`/teacher/qr-sessions/${activeSession.value.id}/code`)
    activeSession.value = s
    secondsLeft.value = s.seconds_remaining ?? 0
    if (!s.is_open) activeSession.value = null
  } catch {}
}
const tick = () => {
  now.value = Date.now()
  if (!activeSession.value) return
  if (new Date(activeSession.value.expires_at).getTime() <= now.value) { activeSession.value = null; return }
  if (isRotating.value) {
    secondsLeft.value = Math.max(0, secondsLeft.value - 1)
    if (secondsLeft.value <= 0) refreshCode()
  }
}
onMounted(() => { timer = setInterval(tick, 1000) })
onBeforeUnmount(() => { if (timer) clearInterval(timer) })

onMounted(async () => {
  try {
    ;[classes.value, timeSlots.value] = await Promise.all([
      apiFetch('/teacher/classes'),
      apiFetch('/teacher/time-slots'),
    ])
  } catch {}
  loading.value = false
})

const generate = async () => {
  if (!selectedClass.value) return
  generating.value = true
  try {
    activeSession.value = await apiFetch('/teacher/qr-sessions', {
      method: 'POST',
      body: {
        class_subject_id: selectedClass.value,
        time_slot_id: selectedSlot.value || null,
        date: selectedDate.value,
        duration_minutes: duration.value,
        rotate_seconds: Number(rotate.value),
        late_after_minutes: lateAfter.value === null || (lateAfter.value as any) === '' ? null : lateAfter.value,
        ...(useLocation.value && location.value
          ? { latitude: location.value.latitude, longitude: location.value.longitude, radius_m: radius.value }
          : {}),
      },
    })
    secondsLeft.value = activeSession.value?.seconds_remaining ?? 0
  } catch {}
  generating.value = false
}

const deactivate = async () => {
  if (!activeSession.value) return
  try {
    await apiFetch(`/teacher/qr-sessions/${activeSession.value.id}`, { method: 'DELETE' })
    activeSession.value = null
  } catch {}
}

const expiresIn = computed(() => {
  if (!activeSession.value?.expires_at) return ''
  const diff = new Date(activeSession.value.expires_at).getTime() - now.value
  if (diff <= 0) return 'Expired'
  const mins = Math.floor(diff / 60000)
  const secs = Math.floor((diff % 60000) / 1000)
  return `${mins}m ${secs}s`
})

const classOptions = computed(() =>
  classes.value.map((schoolClass: any) => ({
    value: String(schoolClass.id),
    label: `${schoolClass.school_class?.name ?? schoolClass.class_name} — ${schoolClass.subject?.name ?? schoolClass.subject_name}`,
  }))
)
const timeSlotOptions = computed(() => [
  { value: '', label: __('None') },
  ...timeSlots.value.map((timeSlot: any) => ({
    value: String(timeSlot.id),
    label: `${timeSlot.name} (${timeSlot.start_time}–${timeSlot.end_time})`,
  })),
])

const qrUrl = computed(() =>
  activeSession.value?.code
    ? `${window?.location?.origin?.replace('3001', '3002') ?? 'http://localhost:3002'}/qr?token=${activeSession.value.code}`
    : ''
)
</script>
