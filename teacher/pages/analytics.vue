<template>
  <div class="animate-fade-in">
    <div class="mb-7">
      <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Analytics') }}</h2>
      <p class="text-sm text-slate-500 mt-1">{{ __('Attendance health of your classes and the students who need attention') }}</p>
    </div>

    <div v-if="loading" class="card p-12 text-center text-slate-400 text-sm">{{ __('Loading...') }}</div>

    <template v-else-if="data">
      <!-- Totals -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="card p-5">
          <p class="text-[13px] font-medium text-slate-500">{{ __('Average rate') }}</p>
          <p class="text-3xl font-bold mt-1.5" :class="rateText(data.totals.rate)">{{ data.totals.rate ?? '—' }}<span v-if="data.totals.rate !== null">%</span></p>
        </div>
        <div class="card p-5">
          <p class="text-[13px] font-medium text-slate-500">{{ __('Below minimum') }}</p>
          <p class="text-3xl font-bold mt-1.5 text-rose-600">{{ data.totals.at_risk }}</p>
        </div>
        <div class="card p-5">
          <p class="text-[13px] font-medium text-slate-500">{{ __('Warning') }}</p>
          <p class="text-3xl font-bold mt-1.5 text-amber-600">{{ data.totals.warning }}</p>
        </div>
      </div>

      <!-- One card per class -->
      <div class="grid gap-5">
        <div v-for="cls in data.classes" :key="cls.id" class="card overflow-hidden">
          <div class="p-5 flex flex-wrap items-start gap-5">
            <div class="min-w-[200px] flex-1">
              <p class="font-semibold text-slate-900">{{ cls.subject }}</p>
              <p class="text-[13px] text-slate-500">{{ cls.class }}</p>
              <p class="text-[12px] text-slate-400 mt-1">{{ __('{n} students', { n: cls.students }) }} · {{ __('{n} sessions', { n: cls.sessions }) }} · {{ __('Minimum') }} {{ cls.minimum }}%</p>
            </div>

            <div class="text-center">
              <p class="text-3xl font-bold" :class="rateText(cls.rate, cls.minimum)">{{ cls.rate ?? '—' }}<span v-if="cls.rate !== null" class="text-lg">%</span></p>
              <p class="text-[11px] text-slate-400 uppercase tracking-wider">{{ __('Rate') }}</p>
            </div>

            <!-- Weekly trend -->
            <div>
              <div class="flex items-end gap-1 h-14" :title="__('Last 8 weeks')">
                <div v-for="week in cls.trend" :key="week.week" class="w-4 rounded-t bg-slate-100 relative" style="height: 100%">
                  <div v-if="week.rate !== null" class="absolute bottom-0 inset-x-0 rounded-t"
                    :class="week.rate >= cls.minimum ? 'bg-emerald-500' : 'bg-rose-500'"
                    :style="{ height: Math.max(4, week.rate) + '%' }"
                    :title="`${formatWeek(week.week)}: ${week.rate}%`"></div>
                </div>
              </div>
              <p class="text-[11px] text-slate-400 mt-1 text-center">{{ __('Last 8 weeks') }}</p>
            </div>

            <!-- Standing split -->
            <div class="flex gap-2 text-center">
              <div class="rounded-lg bg-emerald-50 px-3 py-2"><p class="text-lg font-bold text-emerald-700">{{ cls.standings.good }}</p><p class="text-[11px] text-emerald-700">{{ __('Good') }}</p></div>
              <div class="rounded-lg bg-amber-50 px-3 py-2"><p class="text-lg font-bold text-amber-700">{{ cls.standings.warning }}</p><p class="text-[11px] text-amber-700">{{ __('Warning') }}</p></div>
              <div class="rounded-lg bg-rose-50 px-3 py-2"><p class="text-lg font-bold text-rose-700">{{ cls.standings.at_risk }}</p><p class="text-[11px] text-rose-700">{{ __('At risk') }}</p></div>
            </div>
          </div>

          <!-- Students needing attention -->
          <div v-if="cls.atRisk.length" class="border-t border-slate-100">
            <button class="w-full px-5 py-2.5 text-left text-[13px] font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer flex items-center gap-2" @click="toggle(cls.id)">
              <span class="transition-transform" :class="open[cls.id] ? 'rotate-90' : ''">›</span>
              {{ __('{n} students need attention', { n: cls.atRisk.length }) }}
            </button>
            <table v-if="open[cls.id]" class="w-full text-[13px]">
              <thead class="bg-slate-50 text-slate-500 text-[12px]">
                <tr>
                  <th class="text-left font-medium px-5 py-2">{{ __('Student') }}</th>
                  <th class="text-right font-medium px-3 py-2">{{ __('Sessions') }}</th>
                  <th class="text-right font-medium px-3 py-2">{{ __('Absent') }}</th>
                  <th class="text-right font-medium px-3 py-2">{{ __('Late') }}</th>
                  <th class="text-right font-medium px-5 py-2">{{ __('Rate') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="student in cls.atRisk" :key="student.id" class="border-t border-slate-100">
                  <td class="px-5 py-2"><span class="font-medium text-slate-900">{{ student.name }}</span> <span class="text-[12px] text-slate-400 font-mono">{{ student.id_number }}</span></td>
                  <td class="text-right px-3 py-2 font-mono">{{ student.sessions }}</td>
                  <td class="text-right px-3 py-2 font-mono text-rose-600">{{ student.absent }}</td>
                  <td class="text-right px-3 py-2 font-mono text-amber-600">{{ student.late }}</td>
                  <td class="text-right px-5 py-2 font-mono font-semibold" :class="student.standing === 'at_risk' ? 'text-rose-600' : 'text-amber-600'">{{ student.rate }}%</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div v-if="!data.classes.length" class="card p-12 text-center text-slate-400">{{ __('You have no classes yet.') }}</div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'

definePageMeta({ middleware: 'auth' })

const { apiFetch } = useApi()
const data = ref<any>(null)
const loading = ref(true)
const open = reactive<Record<number, boolean>>({})

const toggle = (id: number) => { open[id] = !open[id] }
const rateText = (rate: number | null, minimum = 80) =>
  rate === null ? 'text-slate-300' : rate >= minimum ? 'text-emerald-600' : 'text-rose-600'
const formatWeek = (date: string) => new Date(date).toLocaleDateString(undefined, { month: 'short', day: 'numeric' })

onMounted(async () => {
  try { data.value = await apiFetch('/teacher/analytics') } catch {}
  loading.value = false
})
</script>
