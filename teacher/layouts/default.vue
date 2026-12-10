<template>
  <div class="min-h-screen app-shell">

    <!-- Mobile overlay -->
    <Transition name="fade">
      <button
        v-if="sidebarOpen"
        type="button"
        :aria-label="__('Close sidebar')"
        tabindex="-1"
        class="fixed inset-0 bg-slate-900/60 z-30 lg:hidden"
        @click="sidebarOpen = false"
      />
    </Transition>

    <!-- Sidebar -->
    <aside
      id="teacher-sidebar"
      class="fixed inset-y-0 left-0 w-[260px] app-sidebar flex flex-col z-40 transition-transform duration-300 motion-reduce:transition-none"
      :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
      @keydown.esc="sidebarOpen = false"
    >
      <!-- Brand -->
      <div class="flex shrink-0 items-center gap-3 h-[72px] px-6 border-b border-[#2a4167]">
        <div class="w-10 h-10 shrink-0 rounded-xl overflow-hidden bg-white">
          <img :src="logoUrl" @error="onLogoError" alt="BELTEI" class="w-full h-full object-cover" />
        </div>
        <div class="min-w-0 flex-1">
          <h1 class="text-[15px] font-bold text-white tracking-tight">WebSAMS</h1>
          <p class="text-[10px] text-[#b8c8e1] font-medium tracking-[0.12em] uppercase mt-0.5 truncate">{{ __('Teacher Portal') }}</p>
        </div>
        <button type="button" :aria-label="__('Close sidebar')" class="sidebar-icon-button inline-flex items-center justify-center shrink-0 lg:hidden" @click="sidebarOpen = false">
          <X class="w-[18px] h-[18px]" aria-hidden="true" />
        </button>
      </div>

      <!-- Navigation -->
      <nav :aria-label="__('Teacher Portal')" class="sidebar-navigation flex-1 min-h-0 px-3 py-5 overflow-y-auto">
        <div v-for="(group, gi) in navigation" :key="group.key" :class="gi > 0 ? 'mt-3' : ''">
          <button
            v-if="group.label"
            type="button"
            class="sidebar-group"
            :class="{ 'sidebar-group--active': groupHasActive(group) }"
            :aria-expanded="isGroupOpen(group.key)"
            :aria-controls="`nav-group-${group.key}`"
            @click="toggleGroup(group.key)"
          >
            <span class="flex items-center gap-2">
              {{ group.label }}
              <span v-if="!isGroupOpen(group.key) && groupHasActive(group)" class="w-1.5 h-1.5 rounded-full bg-[#d4a017]" aria-hidden="true" />
            </span>
            <ChevronDown
              class="w-3.5 h-3.5 transition-transform duration-200"
              :class="isGroupOpen(group.key) ? '' : '-rotate-90'"
              aria-hidden="true"
            />
          </button>
          <div
            :id="`nav-group-${group.key}`"
            class="grid transition-[grid-template-rows] duration-200 ease-out motion-reduce:transition-none"
            :class="!group.label || isGroupOpen(group.key) ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
          >
            <div class="overflow-hidden space-y-1" :inert="group.label && !isGroupOpen(group.key) ? true : undefined">
              <NuxtLink
                v-for="item in group.items"
                :key="item.key"
                :to="item.href"
                class="sidebar-link"
                :aria-current="isActive(item) ? 'page' : undefined"
                @click="sidebarOpen = false"
              >
                <span class="sidebar-link__icon" aria-hidden="true">
                  <component :is="item.icon" class="w-[18px] h-[18px]" :stroke-width="1.8" />
                </span>
                <span class="min-w-0 flex-1 leading-5">{{ item.name }}</span>
              </NuxtLink>
            </div>
          </div>
        </div>
      </nav>

      <!-- User section -->
      <div class="shrink-0 p-3 border-t border-[#2a4167]">
        <div class="flex items-center gap-1 rounded-xl border border-[#2a4167] bg-[#1c355e] p-2">
          <NuxtLink to="/profile" :aria-label="__('Profile')" class="sidebar-account flex min-w-0 flex-1 items-center gap-3 rounded-lg p-1" @click="sidebarOpen = false">
            <div class="h-9 w-9 rounded-lg overflow-hidden shrink-0">
              <img v-if="photoUrl" :src="photoUrl" alt="" class="h-full w-full object-cover" />
              <div v-else class="h-full w-full bg-[#d4a017] flex items-center justify-center text-[#162d56] text-sm font-bold">
                {{ user?.name?.charAt(0) || 'T' }}
              </div>
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-[13px] font-semibold text-white truncate">{{ user?.name || __('Teacher') }}</p>
              <p class="text-[11px] text-[#b8c8e1] truncate mt-0.5">{{ __('Teacher Portal') }}</p>
            </div>
          </NuxtLink>
          <button
            type="button"
            @click="handleLogout"
            :title="__('Sign Out')"
            :aria-label="__('Sign Out')"
            class="sidebar-icon-button sidebar-signout inline-flex items-center justify-center shrink-0"
          >
            <LogOut class="w-[18px] h-[18px]" aria-hidden="true" />
          </button>
        </div>
      </div>
    </aside>

    <!-- Main content -->
    <div class="lg:pl-[260px]">
      <!-- Top bar -->
      <header class="sticky top-0 z-20 flex items-center justify-between h-[72px] px-6 lg:px-8 app-topbar">
        <div class="flex items-center gap-3">
          <!-- Hamburger (mobile) -->
          <button
            type="button"
            :aria-label="__('Open sidebar')"
            aria-controls="teacher-sidebar"
            :aria-expanded="sidebarOpen"
            class="lg:hidden w-9 h-9 flex cursor-pointer items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 transition-colors"
            @click="sidebarOpen = true"
          >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <div class="h-8 w-1 rounded-full bg-gradient-to-b from-[#d4a017] to-beltei hidden lg:block"></div>
          <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider hidden lg:block">{{ __('BELTEI International University') }}</p>
            <p class="text-[13px] font-medium text-slate-600">{{ __('Teacher Portal') }}</p>
          </div>
        </div>
        <div class="flex items-center gap-3">
          <!-- Language switcher -->
          <Popover>
            <PopoverTrigger as-child>
              <button class="flex cursor-pointer items-center gap-1.5 h-9 px-3 rounded-lg text-[12px] font-medium text-slate-600 hover:bg-slate-100 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 010 20M12 2a15 15 0 000 20"/></svg>
                {{ currentLocaleName }}
                <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M19 9l-7 7-7-7"/></svg>
              </button>
            </PopoverTrigger>
            <PopoverContent class="w-36 p-1" align="end">
              <button
                v-for="loc in locales"
                :key="loc.code"
                @click="setLocale(loc.code)"
                class="w-full flex items-center justify-between gap-2 cursor-pointer px-3 py-2 text-[13px] rounded-md transition-colors"
                :class="loc.code === locale ? 'bg-slate-100 text-slate-900 font-semibold' : 'text-slate-600 hover:bg-slate-50'"
              >
                {{ loc.name }}
                <svg v-if="loc.code === locale" class="w-3.5 h-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M5 13l4 4L19 7"/></svg>
              </button>
            </PopoverContent>
          </Popover>

          <!-- Theme toggle -->
          <button
            type="button"
            @click="toggleDark"
            :title="__('Toggle theme')" :aria-label="__('Toggle theme')"
            class="flex cursor-pointer items-center justify-center h-9 w-9 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 transition-colors"
          >
            <Moon class="w-[18px] h-[18px] dark:hidden" :stroke-width="1.8" />
            <Sun class="w-[18px] h-[18px] hidden dark:block" :stroke-width="1.8" />
          </button>

          <div class="text-right mr-2 hidden sm:block">
            <p class="text-[13px] font-semibold text-slate-700">{{ user?.name }}</p>
            <p class="text-[11px] text-slate-400">{{ __('Teacher') }}</p>
          </div>
          <div class="h-9 w-9 rounded-lg overflow-hidden shrink-0">
            <img v-if="photoUrl" :src="photoUrl" alt="" class="h-full w-full object-cover" />
            <div v-else class="h-full w-full bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center text-slate-500 text-sm font-bold">
              {{ user?.name?.charAt(0) }}
            </div>
          </div>
        </div>
      </header>

      <main class="p-6 lg:p-8">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted, watch } from 'vue'
import { Bell, ChevronDown, ClipboardCheck, ClipboardList, GraduationCap, History, LayoutDashboard, LogOut, Megaphone, Moon, QrCode, Sun, UserRound, X, ChartColumn } from 'lucide-vue-next'
import { Popover, PopoverTrigger, PopoverContent } from '@/components/ui/popover'

const { user, logout } = useAuth()
const { locale, locales, setLocale } = useI18n()

// Light / dark theme (persisted by @nuxtjs/color-mode)
const colorMode = useColorMode()
const toggleDark = () => {
  colorMode.preference = colorMode.value === 'dark' ? 'light' : 'dark'
}
const { logoUrl, loadBranding, onLogoError } = useBranding()
onMounted(loadBranding)

// Resolve the user's profile photo to a full storage URL (same scheme as the
// profile page). Falls back to the name initial when there's no photo.
const config = useRuntimeConfig()
const storageBase = (config.public.apiBase as string).replace(/\/api\/?$/, '/storage')
const photoUrl = computed(() =>
  user.value?.profile_photo ? `${storageBase}/${user.value.profile_photo}` : null,
)

type NavItem = { key: string; name: string; href: string; icon: any; exact?: boolean }
type NavGroup = { key: string; label: string | null; items: NavItem[] }

const navigation = computed<NavGroup[]>(() => [
  {
    key: 'main',
    label: null,
    items: [
      { key: 'dashboard', name: __('Dashboard'), href: '/', icon: LayoutDashboard, exact: true },
    ],
  },
  {
    key: 'teaching',
    label: __('Teaching'),
    items: [
      { key: 'classes', name: __('My Classes'),      href: '/classes',  icon: GraduationCap },
      { key: 'excuses', name: __('Excuse Requests'), href: '/excuses',  icon: ClipboardList },
    ],
  },
  {
    key: 'attendance',
    label: __('Attendance'),
    items: [
      { key: 'markAttendance', name: __('Mark Attendance'), href: '/attendance/mark', icon: ClipboardCheck },
      { key: 'qrSession',      name: __('QR Attendance'),   href: '/qr',              icon: QrCode },
      { key: 'history',        name: __('History'),         href: '/attendance',      icon: History, exact: true },
      { key: 'analytics',      name: __('Analytics'),       href: '/analytics',       icon: ChartColumn },
    ],
  },
  {
    key: 'communication',
    label: __('Communication'),
    items: [
      { key: 'announcements', name: __('Announcements'), href: '/announcements', icon: Megaphone },
      { key: 'notifications', name: __('Notifications'), href: '/notifications', icon: Bell },
    ],
  },
  {
    key: 'account',
    label: __('Account'),
    items: [
      { key: 'profile', name: __('Profile'), href: '/profile', icon: UserRound },
    ],
  },
])

const currentLocaleName = computed(() => {
  const found = (locales.value as any[]).find((localeOption) => localeOption.code === locale.value)
  return found?.name ?? locale.value
})

const route = useRoute()
const isActive = (item: { href: string; exact?: boolean }) =>
  item.exact ? route.path === item.href : route.path === item.href || route.path.startsWith(item.href + '/')

const sidebarOpen = ref(false)

// Group collapse state — persisted in localStorage; the active page's group always opens
const GROUPS_KEY = 'teacher_sidebar_groups'
const groupState = ref<Record<string, boolean>>({})
const isGroupOpen = (key: string) => groupState.value[key] !== false
const groupHasActive = (group: NavGroup) => group.items.some(isActive)
const saveGroups = () => {
  if (import.meta.client) localStorage.setItem(GROUPS_KEY, JSON.stringify(groupState.value))
}
const toggleGroup = (key: string) => {
  groupState.value = { ...groupState.value, [key]: !isGroupOpen(key) }
  saveGroups()
}
const openActiveGroup = () => {
  const active = navigation.value.find(groupHasActive)
  if (active && !isGroupOpen(active.key)) toggleGroup(active.key)
}
onMounted(() => {
  try { groupState.value = JSON.parse(localStorage.getItem(GROUPS_KEY) || '{}') } catch { groupState.value = {} }
  openActiveGroup()
})
watch(() => route.path, openActiveGroup)

const handleLogout = async () => {
  await logout()
  navigateTo('/auth/login')
}
</script>

<style scoped>
.sidebar-navigation {
  scrollbar-width: thin;
  scrollbar-color: #52698d #162d56;
}

.sidebar-group {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 6px 12px;
  margin-bottom: 4px;
  border-radius: 8px;
  color: #8ea3c4;
  font-size: 10.5px;
  font-weight: 600;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  cursor: pointer;
  transition: color 0.15s ease;
}
.sidebar-group:hover { color: #ffffff; }
.sidebar-group--active { color: #f0c75e; }
.sidebar-group:focus-visible {
  outline: 2px solid #f0c75e;
  outline-offset: 2px;
}

.sidebar-link {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 9px 12px;
  border: 1px solid transparent;
  border-radius: 12px;
  color: #c6d2e6;
  font-size: 13px;
  font-weight: 500;
  transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.sidebar-link:hover {
  color: #ffffff;
  background: #213b65;
}
.sidebar-link[aria-current="page"] {
  color: #ffffff;
  background: #2b4267;
  border-color: #41577a;
  box-shadow: inset 3px 0 0 #d4a017;
  font-weight: 600;
}
.sidebar-link__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  width: 32px;
  height: 32px;
  border-radius: 8px;
  color: #b8c8e1;
  background: #20395f;
}
.sidebar-link:hover .sidebar-link__icon {
  color: #ffffff;
}
.sidebar-link[aria-current="page"] .sidebar-link__icon {
  color: #f0c75e;
  background: #414956;
}
.sidebar-icon-button {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  color: #b8c8e1;
  cursor: pointer;
  transition: background-color 0.15s ease, color 0.15s ease;
}
.sidebar-icon-button:hover,
.sidebar-account:hover {
  color: #ffffff;
  background: #2b4267;
}
.sidebar-signout:hover {
  color: #fecdd3;
  background: #49344d;
}
.sidebar-link:focus-visible,
.sidebar-icon-button:focus-visible,
.sidebar-account:focus-visible {
  outline: 2px solid #f0c75e;
  outline-offset: 2px;
}

.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
