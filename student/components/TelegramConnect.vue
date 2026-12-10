<template>
  <div class="card p-6 space-y-4">
    <div>
      <h3 class="text-base font-semibold text-slate-900">{{ __('Telegram Notifications') }}</h3>
      <p class="text-[13px] text-slate-500 mt-1">{{ __('Get your WebSAMS notifications in Telegram as well.') }}</p>
    </div>

    <p v-if="loading" class="text-sm text-slate-400">{{ __('Loading...') }}</p>

    <div v-else-if="errorMsg && !status" class="space-y-3">
      <p class="text-[13px] text-rose-600">{{ errorMsg }}</p>
      <Button variant="outline" size="sm" :disabled="busy" @click="load(false)">{{ __('Retry') }}</Button>
    </div>

    <template v-else-if="status">
      <p v-if="!status.enabled" class="text-[13px] text-slate-500">{{ __('Telegram notifications are not turned on by the administrator.') }}</p>

      <div v-else-if="status.connected" class="flex flex-wrap items-center gap-3">
        <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">✓ {{ __('Connected') }}</span>
        <span v-if="status.bot" class="text-[13px] text-slate-500">@{{ status.bot }}</span>
        <Button variant="outline" size="sm" :disabled="busy" @click="disconnect">{{ __('Disconnect') }}</Button>
      </div>

      <p v-else-if="!status.link_url" class="text-[13px] text-slate-500">
        {{ __('Telegram bot username is not configured yet. Please contact the administrator.') }}
      </p>

      <div v-else class="space-y-3">
        <ol class="text-[13px] text-slate-600 list-decimal pl-5 space-y-1">
          <li>{{ __('Press "Connect Telegram". Telegram opens the WebSAMS bot.') }}</li>
          <li>{{ __('Press Start in Telegram.') }}</li>
          <li>{{ __('Come back here and press "Check".') }}</li>
        </ol>
        <div class="flex flex-wrap gap-2">
          <Button as-child><a :href="status.link_url" target="_blank" rel="noopener">{{ __('Connect Telegram') }}</a></Button>
          <Button variant="outline" :disabled="busy" @click="load(true)">{{ __('Check') }}</Button>
        </div>
        <p v-if="errorMsg" class="text-[12px] text-rose-600">{{ errorMsg }}</p>
        <p v-else-if="checkMsg" class="text-[12px] text-amber-600">{{ checkMsg }}</p>
        <p class="text-[12px] text-slate-400">{{ __('The link works once and expires after 15 minutes.') }}</p>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'

const { apiFetch } = useApi()
const status = ref<any>(null)
const loading = ref(true)
const busy = ref(false)
const errorMsg = ref('')
const checkMsg = ref('')

const load = async (check = false) => {
  busy.value = true
  errorMsg.value = ''
  checkMsg.value = ''
  try {
    const res: any = await apiFetch(check ? '/telegram?check=1' : '/telegram')
    status.value = res
    if (check && !res.connected) {
      if (res.poll_error) {
        errorMsg.value = res.poll_error
      } else {
        checkMsg.value = __('Not connected yet. Press Start in Telegram, then press Check again.')
      }
    }
  } catch (e: any) {
    errorMsg.value = e?.data?.message || __('Could not load Telegram status.')
  }
  busy.value = false
  loading.value = false
}

const disconnect = async () => {
  busy.value = true
  errorMsg.value = ''
  checkMsg.value = ''
  try { await apiFetch('/telegram', { method: 'DELETE' }) } catch {}
  await load(false)
}

onMounted(() => load(false))
</script>
