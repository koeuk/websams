<template>
  <div>
    <!-- Contact & photo -->
    <form v-if="section !== 'password'" class="card p-6 sm:p-8 animate-fade-in-up" @submit.prevent="saveProfile">
      <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-[0.14em] mb-5 flex items-center gap-2">
        <span class="w-1.5 h-1.5 rounded-full bg-[#d4a017]"></span>{{ __('Edit Profile') }}
      </h4>
      <div class="space-y-5">
        <div class="space-y-1.5">
          <Label>{{ __('Profile Photo') }}</Label>
          <div class="flex items-center gap-4">
            <img v-if="photoPreview" :src="photoPreview" alt="" class="h-20 w-20 rounded-xl object-cover ring-2 ring-slate-100" @error="photoPreview = null" />
            <div v-else class="h-20 w-20 rounded-xl flex items-center justify-center text-white text-2xl font-bold" style="background: linear-gradient(135deg, #1e3a6e, #2a4f8f);">
              {{ profile?.name?.charAt(0) }}
            </div>
            <div>
              <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-[13px] font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                <ImagePlus class="w-4 h-4" aria-hidden="true" />
                {{ __('Upload') }}
                <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onPhoto" />
              </label>
              <p class="text-xs text-slate-400 mt-1.5">{{ __('JPG, PNG or WEBP, max 2 MB') }}</p>
            </div>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="space-y-1.5">
            <Label>{{ __('Name') }}</Label>
            <Input :model-value="profile?.name" disabled />
          </div>
          <div class="space-y-1.5">
            <Label>{{ __('Email') }}</Label>
            <Input :model-value="profile?.email" disabled />
          </div>
        </div>
        <p class="text-xs text-slate-400 -mt-2">{{ __('Name and email are managed by the administrator.') }}</p>
        <div class="space-y-1.5">
          <Label for="phone">{{ __('Phone') }}</Label>
          <Input id="phone" v-model="form.phone" maxlength="20" />
        </div>
        <div class="space-y-1.5">
          <Label for="address">{{ __('Address') }}</Label>
          <Input id="address" v-model="form.address" maxlength="255" />
        </div>
        <div class="space-y-1.5">
          <Label for="locale">{{ __('Preferred Language') }}</Label>
          <select id="locale" v-model="form.locale" class="w-full h-9 rounded-md border border-input bg-transparent px-3 text-sm">
            <option value="">{{ __('System default') }}</option>
            <option value="en">English</option>
            <option value="km">ខ្មែរ</option>
            <option value="zh">中文</option>
          </select>
        </div>
        <div v-if="role === 'student'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="space-y-1.5">
            <Label for="ec-name">{{ __('Emergency Contact Name') }}</Label>
            <Input id="ec-name" v-model="form.emergency_contact_name" maxlength="255" />
          </div>
          <div class="space-y-1.5">
            <Label for="ec-phone">{{ __('Emergency Contact Phone') }}</Label>
            <Input id="ec-phone" v-model="form.emergency_contact_phone" maxlength="20" />
          </div>
        </div>
        <p v-if="profileMsg" class="text-sm" :class="profileOk ? 'text-emerald-600' : 'text-rose-600'">{{ profileMsg }}</p>
        <Button type="submit" :disabled="savingProfile">{{ savingProfile ? __('Saving...') : __('Save Changes') }}</Button>
      </div>
    </form>

    <!-- Password -->
    <form v-if="section !== 'profile'" class="card p-6 sm:p-8 animate-fade-in-up" @submit.prevent="savePassword">
      <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-[0.14em] mb-5 flex items-center gap-2">
        <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>{{ __('Change Password') }}
      </h4>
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
import { ImagePlus } from 'lucide-vue-next'

const props = defineProps<{ role: 'teacher' | 'student'; profile: any; section?: 'profile' | 'password' }>()
const emit = defineEmits<{ updated: [user: any] }>()

const { apiFetch } = useApi()
const { fetchUser } = useAuth()

// First validation message from a Laravel 422, or a generic fallback
const errorText = (error: any) => {
  const errors = error?.data?.errors
  return (errors && (Object.values(errors)[0] as string[])[0]) || error?.data?.message || __('Something went wrong.')
}

const form = reactive({
  phone: props.profile?.phone ?? '',
  address: props.profile?.address ?? '',
  locale: props.profile?.locale ?? '',
  emergency_contact_name: props.profile?.emergency_contact_name ?? '',
  emergency_contact_phone: props.profile?.emergency_contact_phone ?? '',
})
const photo = ref<File | null>(null)
const savingProfile = ref(false)
const profileMsg = ref('')
const profileOk = ref(false)

const config = useRuntimeConfig()
const storageBase = (config.public.apiBase as string).replace(/\/api\/?$/, '/storage')
const photoPreview = ref<string | null>(props.profile?.profile_photo ? `${storageBase}/${props.profile.profile_photo}` : null)

const onPhoto = (event: Event) => {
  photo.value = (event.target as HTMLInputElement).files?.[0] ?? null
  if (photo.value) photoPreview.value = URL.createObjectURL(photo.value)
}

const saveProfile = async () => {
  savingProfile.value = true
  profileMsg.value = ''
  const body = new FormData()
  body.append('phone', form.phone ?? '')
  body.append('address', form.address ?? '')
  body.append('locale', form.locale ?? '')
  if (props.role === 'student') {
    body.append('emergency_contact_name', form.emergency_contact_name ?? '')
    body.append('emergency_contact_phone', form.emergency_contact_phone ?? '')
  }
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
