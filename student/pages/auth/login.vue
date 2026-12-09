<template>
  <div class="flex min-h-screen">

    <!-- Left panel — brand -->
    <div
      class="hidden lg:flex lg:w-[52%] flex-col justify-between p-12 relative overflow-hidden"
      style="background: linear-gradient(135deg, #0b1628 0%, #1a3260 60%, #1e3a6e 100%);"
    >
      <!-- Dot grid overlay -->
      <div
        class="absolute inset-0 opacity-[0.04]"
        style="background-image: radial-gradient(white 1px, transparent 1px); background-size: 28px 28px;"
      ></div>

      <!-- Decorative blobs -->
      <div class="absolute -top-32 -right-32 w-80 h-80 rounded-full opacity-[0.10]" style="background: radial-gradient(circle, #d4a017, transparent 70%);"></div>
      <div class="absolute -bottom-24 -left-24 w-72 h-72 rounded-full opacity-[0.06]" style="background: radial-gradient(circle, #2a4f8f, transparent 70%);"></div>

      <!-- Logo -->
      <div class="relative flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl overflow-hidden shadow-lg ring-1 ring-[#c8a415]/30">
          <img :src="logoUrl" @error="onLogoError" alt="BELTEI" class="w-full h-full object-cover" />
        </div>
        <div>
          <h1 class="font-display text-white font-semibold text-[19px] leading-none tracking-tight">WebSAMS</h1>
          <p class="text-[9.5px] text-[#d8b53a]/80 uppercase tracking-[0.2em] font-semibold mt-1">{{ __('Student Portal') }}</p>
        </div>
      </div>

      <!-- Main copy -->
      <div class="relative">
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-[11px] font-semibold text-white/60 border border-white/10 bg-white/5 mb-6">
          <span class="w-1.5 h-1.5 rounded-full bg-[#d8b53a]"></span>
          {{ __('BELTEI International University') }}
        </div>
        <h2 class="font-display text-[40px] font-medium text-white leading-[1.12] tracking-tight mb-4">
          {{ __('Track your attendance, stay on track.') }}
        </h2>
        <p class="text-slate-400 text-[15px] leading-relaxed max-w-xs">
          {{ __('View your records, monitor your rate, and never miss an alert — all from one place.') }}
        </p>
      </div>

      <!-- Feature bullets -->
      <div class="relative space-y-3">
        <div v-for="feature in features" :key="feature.text" class="flex items-center gap-3">
          <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0" style="background: rgba(212,160,23,0.15);">
            <svg v-if="feature.icon === 'check'" class="w-3.5 h-3.5" style="color: #d4a017;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            <svg v-else-if="feature.icon === 'chart'" class="w-3.5 h-3.5" style="color: #d4a017;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M16 8v8M12 11v5M8 14v2" />
            </svg>
            <svg v-else-if="feature.icon === 'bell'" class="w-3.5 h-3.5" style="color: #d4a017;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
          </div>
          <span class="text-[13px] text-slate-300">{{ feature.text }}</span>
        </div>
      </div>
    </div>

    <!-- Right panel — form -->
    <div
      ref="pageRef"
      class="login-page-wrapper flex-1 flex items-center justify-center p-8 bg-[#f7f5f0]"
      :style="spotlightStyle"
    >
      <div class="login-atmosphere" aria-hidden="true"></div>
      <div class="login-spotlight" aria-hidden="true"></div>

      <div class="w-full max-w-sm relative">

        <!-- Mobile logo -->
        <div class="flex lg:hidden items-center justify-center gap-3 mb-8 login-entrance login-entrance-delay-1">
          <div class="w-10 h-10 rounded-xl overflow-hidden">
            <img :src="logoUrl" @error="onLogoError" alt="BELTEI" class="w-full h-full object-cover" />
          </div>
          <div>
            <h1 class="font-display font-semibold text-slate-900 text-[18px] leading-none">WebSAMS</h1>
            <p class="text-[10px] text-beltei-gold uppercase tracking-[0.18em] font-semibold mt-1">{{ __('Student Portal') }}</p>
          </div>
        </div>

        <div class="mb-8 login-entrance login-entrance-delay-1">
          <h2 class="page-title text-[30px]">{{ __('Welcome back') }}</h2>
          <div class="gold-rule mt-2.5"></div>
          <p class="text-sm text-slate-500 mt-3">{{ __('Sign in to your student account') }}</p>
        </div>

        <div v-if="error" class="mb-5 flex items-center gap-2.5 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-[13px] text-rose-700">
          <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          {{ error }}
        </div>

        <form @submit.prevent="submit" class="space-y-5 login-entrance login-entrance-delay-2">
          <div class="space-y-1.5">
            <Label class="text-[13px] font-semibold text-slate-600">{{ __('Email address') }}</Label>
            <Input
              v-model="email" type="email" required autofocus
              placeholder="student@websams.com"
            />
          </div>
          <div class="space-y-1.5">
            <Label class="text-[13px] font-semibold text-slate-600">{{ __('Password') }}</Label>
            <div class="relative">
              <Input
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                required
                class="pr-10"
                placeholder="••••••••"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer text-slate-400 hover:text-slate-600 transition-colors"
              >
                <svg v-if="!showPassword" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                </svg>
              </button>
            </div>
          </div>

          <Button
            type="submit"
            :disabled="loading"
            class="w-full py-3 h-auto text-[14px]"
          >
            <svg v-if="!loading" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
            </svg>
            <svg v-else class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
            </svg>
            {{ loading ? __('Signing in...') : __('Sign In') }}
          </Button>
        </form>

        <p class="text-center text-[12px] text-slate-400 mt-8 login-entrance login-entrance-delay-3">
          {{ __('BELTEI International University © 2025') }}
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useMouseInElement } from '@vueuse/core'

definePageMeta({ layout: false, middleware: 'auth' })

const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)
const showPassword = ref(false)

const pageRef = ref<HTMLElement | null>(null)
const { elementX, elementY, isOutside } = useMouseInElement(pageRef)

const spotlightStyle = computed(() => ({
  '--mouse-x': `${elementX.value}px`,
  '--mouse-y': `${elementY.value}px`,
  '--mouse-opacity': isOutside.value ? 0 : 1,
}))

const { logoUrl, loadBranding, onLogoError } = useBranding()
onMounted(loadBranding)

const { login } = useAuth()

const submit = async () => {
  error.value = ''
  loading.value = true
  try {
    await login(email.value, password.value)
    navigateTo('/')
  } catch (e: any) {
    error.value = e?.data?.message || __('Invalid credentials.')
  } finally {
    loading.value = false
  }
}

const features = computed(() => [
  { icon: 'check', text: __('Real-time attendance tracking') },
  { icon: 'chart', text: __('Attendance rate by subject') },
  { icon: 'bell', text: __('Instant absence notifications') },
])
</script>

<style scoped>
.login-page-wrapper {
  position: relative;
  isolation: isolate;
}

.login-atmosphere,
.login-spotlight {
  position: absolute;
  inset: 0;
  pointer-events: none;
  z-index: -1;
  overflow: clip;
  -webkit-mask-image: linear-gradient(180deg, #000 0%, #000 60%, transparent 100%);
          mask-image: linear-gradient(180deg, #000 0%, #000 60%, transparent 100%);
}

.login-atmosphere::before {
  content: '';
  position: absolute;
  inset: 0;
  background-image: radial-gradient(rgba(15, 23, 42, 0.08) 1px, transparent 1px);
  background-size: 18px 18px;
}

.login-atmosphere::after {
  content: '';
  position: absolute;
  inset: 0;
  background:
    radial-gradient(at top right, rgba(212, 160, 23, 0.22), transparent 55%),
    radial-gradient(at bottom left, rgba(42, 79, 143, 0.14), transparent 55%);
}

.login-spotlight {
  background: radial-gradient(
    600px circle at var(--mouse-x, 50%) var(--mouse-y, 50%),
    rgba(212, 160, 23, 0.22),
    transparent 50%
  );
  opacity: var(--mouse-opacity, 0);
  transition: opacity 220ms ease-out;
}

@keyframes login-entrance {
  from {
    opacity: 0;
    transform: translateY(6px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.login-entrance {
  animation: login-entrance 600ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.login-entrance-delay-1 { animation-delay: 80ms; }
.login-entrance-delay-2 { animation-delay: 180ms; }
.login-entrance-delay-3 { animation-delay: 280ms; }

@media (prefers-reduced-motion: reduce) {
  .login-spotlight { display: none; }
  .login-entrance { animation: none; }
}
</style>
