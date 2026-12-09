<template>
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mt-5">
    <!-- Contact & photo -->
    <form class="card p-6 animate-fade-in-up" @submit.prevent="saveProfile">
      <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-[0.14em] mb-4">{{ __('Edit Profile') }}</h4>
      <div class="space-y-4">
        <div class="space-y-1.5">
          <Label for="phone">{{ __('Phone') }}</Label>
          <Input id="phone" v-model="form.phone" maxlength="20" />
        </div>
        <div class="space-y-1.5">
          <Label for="address">{{ __('Address') }}</Label>
          <Input id="address" v-model="form.address" maxlength="255" />
        </div>
        <div class="space-y-1.5">
          <Label for="photo">{{ __('Profile Photo') }}</Label>
          <input id="photo" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-slate-600" @change="onPhoto" />
          <p class="text-xs text-slate-400">{{ __('JPG, PNG or WEBP, max 2 MB') }}</p>
        </div>
        <p v-if="profileMsg" class="text-sm" :class="profileOk ? 'text-emerald-600' : 'text-rose-600'">{{ profileMsg }}</p>
        <Button type="submit" :disabled="savingProfile">{{ savingProfile ? __('Saving...') : __('Save Changes') }}</Button>
      </div>
    </form>

    <!-- Password -->
    <form class="card p-6 animate-fade-in-up" @submit.prevent="savePassword">
      <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-[0.14em] mb-4">{{ __('Change Password') }}</h4>
      <div class="space-y-4">
        <div class="space-y-1.5">
          <Label for="current_password">{{ __('Current Password') }}</Label>
          <Input id="current_password" v-model="pw.current_password" type="password" autocomplete="current-password" required />
        </div>
        <div class="space-y-1.5">
          <Label for="password">{{ __('New Password') }}</Label>
          <Input id="password" v-model="pw.password" type="password" autocomplete="new-password" minlength="8" required />
        </div>
        <div class="space-y-1.5">
          <Label for="password_confirmation">{{ __('Confirm New Password') }}</Label>
          <Input id="password_confirmation" v-model="pw.password_confirmation" type="password" autocomplete="new-password" required />
        </div>
        <p v-if="pwMsg" class="text-sm" :class="pwOk ? 'text-emerald-600' : 'text-rose-600'">{{ pwMsg }}</p>
        <Button type="submit" :disabled="savingPw">{{ savingPw ? __('Saving...') : __('Change Password') }}</Button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'

const props = defineProps<{ role: 'teacher' | 'student'; profile: any }>()
const emit = defineEmits<{ updated: [user: any] }>()

const { apiFetch } = useApi()
const { fetchUser } = useAuth()

// First validation message from a Laravel 422, or a generic fallback
const errorText = (e: any) => {
  const errors = e?.data?.errors
  return (errors && (Object.values(errors)[0] as string[])[0]) || e?.data?.message || __('Something went wrong.')
}

const form = reactive({ phone: props.profile?.phone ?? '', address: props.profile?.address ?? '' })
const photo = ref<File | null>(null)
const savingProfile = ref(false)
const profileMsg = ref('')
const profileOk = ref(false)

const onPhoto = (e: Event) => { photo.value = (e.target as HTMLInputElement).files?.[0] ?? null }

const saveProfile = async () => {
  savingProfile.value = true
  profileMsg.value = ''
  const body = new FormData()
  body.append('phone', form.phone ?? '')
  body.append('address', form.address ?? '')
  if (photo.value) body.append('profile_photo', photo.value)
  try {
    const res: any = await apiFetch(`/${props.role}/profile`, { method: 'POST', body, headers: { Accept: 'application/json' } })
    profileOk.value = true
    profileMsg.value = __('Profile updated.')
    emit('updated', res.user)
    fetchUser() // refresh avatar in the header
  } catch (e) {
    profileOk.value = false
    profileMsg.value = errorText(e)
  } finally {
    savingProfile.value = false
  }
}

const pw = reactive({ current_password: '', password: '', password_confirmation: '' })
const savingPw = ref(false)
const pwMsg = ref('')
const pwOk = ref(false)

const savePassword = async () => {
  savingPw.value = true
  pwMsg.value = ''
  try {
    await apiFetch(`/${props.role}/password`, { method: 'PUT', body: { ...pw }, headers: { Accept: 'application/json' } })
    pwOk.value = true
    pwMsg.value = __('Password changed. Other devices have been signed out.')
    Object.assign(pw, { current_password: '', password: '', password_confirmation: '' })
  } catch (e) {
    pwOk.value = false
    pwMsg.value = errorText(e)
  } finally {
    savingPw.value = false
  }
}
</script>
