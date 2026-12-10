<template>
    <div class="min-h-screen app-shell">
        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 app-sidebar flex flex-col z-30 transition-[width] duration-300 ease-in-out"
            :class="sidebarOpen ? 'w-[260px]' : 'w-[76px]'"
        >
            <!-- Brand -->
            <div
                class="flex items-center gap-3 h-[72px] border-b border-white/[0.06] overflow-hidden transition-all duration-300"
                :class="sidebarOpen ? 'px-6' : 'px-0 justify-center'"
            >
                <div class="w-10 h-10 rounded-xl overflow-hidden shadow-lg shrink-0">
                    <img :src="logoSrc" @error="logoError = true" alt="BELTEI" class="w-full h-full object-cover" />
                </div>
                <div v-show="sidebarOpen" class="min-w-0">
                    <h1 class="text-[15px] font-bold text-white tracking-tight whitespace-nowrap">{{ __('WebSAMS') }}</h1>
                    <p class="text-[10px] text-slate-400 font-medium tracking-wider uppercase whitespace-nowrap">{{ __('Admin Portal') }}</p>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 px-3 py-4 overflow-y-auto sidebar-scroll">
                <div v-for="(group, gi) in navigation" :key="group.key" :class="gi > 0 ? 'mt-3' : ''">
                    <!-- Group header (expanded sidebar) -->
                    <button
                        v-if="group.label && sidebarOpen"
                        type="button"
                        @click="toggleGroup(group.key)"
                        class="w-full flex items-center justify-between px-3 py-1.5 mb-1 rounded-lg text-[10.5px] font-semibold uppercase tracking-[0.08em] transition-colors cursor-pointer"
                        :class="groupHasActive(group) ? 'text-beltei-gold/90' : 'text-slate-500 hover:text-slate-300'"
                        :aria-expanded="isGroupOpen(group.key)"
                    >
                        <span class="flex items-center gap-2">
                            {{ group.label }}
                            <span
                                v-if="!isGroupOpen(group.key) && groupHasActive(group)"
                                class="w-1.5 h-1.5 rounded-full bg-beltei-gold"
                            ></span>
                        </span>
                        <svg
                            class="w-3.5 h-3.5 transition-transform duration-200"
                            :class="isGroupOpen(group.key) ? 'rotate-0' : '-rotate-90'"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"
                        ><path d="M6 9l6 6 6-6"/></svg>
                    </button>
                    <!-- Divider (icon-only sidebar) -->
                    <div v-else-if="group.label" class="mx-3 my-2 border-t border-white/[0.06]"></div>

                    <div
                        class="grid transition-[grid-template-rows] duration-200 ease-out"
                        :class="!sidebarOpen || !group.label || isGroupOpen(group.key) ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                    >
                        <div class="overflow-hidden space-y-0.5">
                            <Link
                                v-for="item in group.items"
                                :key="item.href"
                                :href="item.href"
                                :title="sidebarOpen ? null : item.name"
                                class="group relative flex items-center gap-3 py-2 rounded-xl text-[13px] font-medium transition-all duration-200"
                                :class="[
                                    sidebarOpen ? 'px-3' : 'px-0 justify-center',
                                    isActive(item.href)
                                        ? 'bg-white/[0.1] text-white nav-active-glow'
                                        : 'text-slate-400 hover:bg-white/[0.05] hover:text-slate-200',
                                ]"
                            >
                                <span
                                    v-if="isActive(item.href)"
                                    class="absolute left-0 top-1/2 -translate-y-1/2 h-5 w-[3px] rounded-r-full bg-beltei-gold"
                                ></span>
                                <div
                                    class="w-8 h-8 rounded-lg flex items-center justify-center transition-colors shrink-0"
                                    :class="isActive(item.href) ? 'bg-beltei-gold/20 text-beltei-gold' : 'bg-white/[0.04] text-slate-500 group-hover:text-slate-300'"
                                >
                                    <svg class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" v-html="icons[item.icon]"></svg>
                                </div>
                                <span v-show="sidebarOpen" class="whitespace-nowrap">{{ item.name }}</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- User section at bottom -->
            <div class="relative px-3 pb-4 pt-2 border-t border-white/[0.06]" v-click-outside="() => (userMenuOpen = false)">
                <button
                    type="button"
                    @click="userMenuOpen = !userMenuOpen"
                    :title="sidebarOpen ? null : user?.name"
                    class="w-full flex items-center gap-3 py-2 rounded-xl hover:bg-white/[0.05] transition-colors text-left cursor-pointer"
                    :class="[sidebarOpen ? 'px-2' : 'px-0 justify-center', { 'bg-white/[0.05]': userMenuOpen }]"
                >
                    <div class="relative shrink-0">
                        <img v-if="user?.profile_photo && !avatarError" :src="`/storage/${user.profile_photo}`" @error="avatarError = true" class="h-9 w-9 rounded-lg object-cover ring-2 ring-white/10" />
                        <div v-else class="h-9 w-9 rounded-lg bg-gradient-to-br from-beltei-gold to-beltei-gold-dark flex items-center justify-center text-white text-xs font-bold ring-2 ring-white/10">
                            {{ user?.name?.charAt(0) }}
                        </div>
                        <div class="absolute -bottom-0.5 -right-0.5 w-3 h-3 bg-emerald-400 rounded-full border-2 border-sidebar"></div>
                    </div>
                    <div v-show="sidebarOpen" class="flex-1 min-w-0">
                        <p class="text-[13px] font-semibold text-white truncate">{{ user?.name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ __('Administrator') }}</p>
                    </div>
                    <svg
                        v-show="sidebarOpen"
                        class="w-4 h-4 text-slate-400 transition-transform shrink-0"
                        :class="{ 'rotate-180': userMenuOpen }"
                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                    ><path d="M18 15l-6-6-6 6"/></svg>
                </button>

                <Transition
                    enter-active-class="transition duration-150 ease-out"
                    enter-from-class="opacity-0 translate-y-1"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition duration-100 ease-in"
                    leave-from-class="opacity-100 translate-y-0"
                    leave-to-class="opacity-0 translate-y-1"
                >
                    <div
                        v-if="userMenuOpen"
                        class="absolute bottom-[calc(100%-8px)] rounded-xl border border-slate-200 bg-white shadow-2xl overflow-hidden z-50"
                        :class="sidebarOpen ? 'left-3 right-3' : 'left-3 w-52'"
                    >
                        <Link
                            v-if="can('settings.manage')"
                            href="/admin/settings?section=general"
                            @click="userMenuOpen = false"
                            class="flex items-center gap-3 px-4 py-2.5 text-[13px] text-slate-700 hover:bg-slate-50 transition-colors"
                        >
                            <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
                            {{ __('Settings') }}
                        </Link>
                        <Link
                            href="/admin/settings?section=profile"
                            @click="userMenuOpen = false"
                            class="flex items-center gap-3 px-4 py-2.5 text-[13px] text-slate-700 hover:bg-slate-50 transition-colors border-t border-slate-100"
                        >
                            <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            {{ __('Profile') }}
                        </Link>
                        <Link
                            href="/logout"
                            method="post"
                            as="button"
                            @click="userMenuOpen = false"
                            class="w-full flex items-center gap-3 px-4 py-2.5 text-[13px] text-rose-600 hover:bg-rose-50 transition-colors border-t border-slate-100"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            {{ __('Sign Out') }}
                        </Link>
                    </div>
                </Transition>
            </div>
        </aside>

        <!-- Main content -->
        <div class="relative z-10 transition-[padding] duration-300 ease-in-out" :class="sidebarOpen ? 'pl-[260px]' : 'pl-[76px]'">
            <!-- Top bar -->
            <header class="sticky top-0 z-20 flex items-center justify-between h-[72px] px-8 app-topbar">
                <div class="flex items-center gap-3">
                    <!-- Sidebar toggle -->
                    <button
                        type="button"
                        @click="toggleSidebar"
                        class="h-9 w-9 inline-flex items-center justify-center rounded-xl surface-button text-slate-600 hover:text-slate-900 cursor-pointer"
                        :title="sidebarOpen ? __('Collapse sidebar') : __('Expand sidebar')"
                        :aria-label="__('Toggle sidebar')"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                    </button>
                    <div class="h-8 w-1 rounded-full bg-gradient-to-b from-beltei-gold to-beltei"></div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">{{ __('BELTEI International University') }}</p>
                        <p class="text-[13px] font-medium text-slate-600">{{ __('Student Attendance Management System') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Theme toggle -->
                    <button
                        type="button"
                        @click="toggleTheme"
                        class="h-9 w-9 inline-flex items-center justify-center rounded-xl surface-button text-slate-600 hover:text-slate-900 cursor-pointer"
                        :title="theme === 'dark' ? __('Light mode') : __('Dark mode')"
                        :aria-label="theme === 'dark' ? __('Light mode') : __('Dark mode')"
                    >
                        <Sun v-if="theme === 'dark'" class="w-4 h-4" :stroke-width="1.8" />
                        <Moon v-else class="w-4 h-4" :stroke-width="1.8" />
                    </button>
                    <!-- Language switcher -->
                    <div class="relative" v-click-outside="() => (langOpen = false)">
                        <button
                            type="button"
                            @click="langOpen = !langOpen"
                            class="h-9 w-9 inline-flex items-center justify-center rounded-xl surface-button text-slate-600 hover:text-slate-900 cursor-pointer"
                            :title="__('Language')"
                            :aria-label="__('Language')"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
                        </button>
                        <div
                            v-if="langOpen"
                            class="absolute right-0 mt-2 w-40 rounded-xl border border-slate-200 bg-white shadow-xl overflow-hidden z-50"
                        >
                            <button
                                v-for="loc in locales"
                                :key="loc.code"
                                type="button"
                                @click="setLocale(loc.code); langOpen = false"
                                class="w-full flex items-center justify-between px-3 py-2 text-[13px] text-left transition-colors"
                                :class="loc.code === locale ? 'bg-slate-100 text-slate-900 font-semibold' : 'text-slate-600 hover:bg-slate-50'"
                            >
                                {{ loc.name }}
                                <svg v-if="loc.code === locale" class="w-3.5 h-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M5 13l4 4L19 7"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="text-right mr-2">
                        <p class="text-[13px] font-semibold text-slate-700">{{ user?.name }}</p>
                        <p class="text-[11px] text-slate-400">{{ __('Admin') }}</p>
                    </div>
                    <Link href="/admin/settings?section=profile">
                        <img v-if="user?.profile_photo && !avatarError" :src="`/storage/${user.profile_photo}`" @error="avatarError = true" class="h-9 w-9 rounded-lg object-cover ring-2 ring-slate-100 hover:ring-beltei-gold/40 transition-all" />
                        <div v-else class="h-9 w-9 rounded-lg bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center text-slate-500 text-sm font-bold hover:ring-2 hover:ring-beltei-gold/40 transition-all">
                            {{ user?.name?.charAt(0) }}
                        </div>
                    </Link>
                </div>
            </header>

            <!-- Page content -->
            <main class="p-8">
                <slot />
            </main>
        </div>
        <Toaster
            rich-colors
            close-button
            theme="light"
            position="bottom-right"
            :duration="4000"
            :offset="{ bottom: '24px', right: '24px' }"
        />
        <FlashMessage />
    </div>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import Toaster from '@/Components/ui/sonner/Sonner.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import { ref, computed, watch } from 'vue';
import { __, useI18n } from '@/Composables/useTranslate';
import { useTheme } from '@/Composables/useTheme';
import { Sun, Moon } from 'lucide-vue-next';

const page = usePage();
const user = page.props.auth.user;
const universityLogo = computed(() => page.props.university_logo || null);
const logoError = ref(false);
const avatarError = ref(false);
watch(universityLogo, () => { logoError.value = false; });
const logoSrc = computed(() => (!logoError.value && universityLogo.value) ? universityLogo.value : '/logo1.png');

const { locale, locales, setLocale } = useI18n();
const { theme, toggleTheme } = useTheme();
const langOpen = ref(false);
const userMenuOpen = ref(false);

// Sidebar open/close — persisted across page navigation
const SIDEBAR_KEY = 'admin_sidebar_open';
const sidebarOpen = ref(
    typeof window !== 'undefined' ? localStorage.getItem(SIDEBAR_KEY) !== '0' : true
);
const toggleSidebar = () => {
    sidebarOpen.value = !sidebarOpen.value;
    if (typeof window !== 'undefined') {
        localStorage.setItem(SIDEBAR_KEY, sidebarOpen.value ? '1' : '0');
    }
};

const icons = {
    dashboard: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    users: '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>',
    courses: '<path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/>',
    subjects: '<path d="M19 21l-7-5-7 5V5a2 2 0 012-2h10a2 2 0 012 2z"/>',
    classes: '<path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
    academicYears: '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18M8 2v4M16 2v4M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01"/>',
    semesters: '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
    attendance: '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/>',
    timeslots: '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
    schedules: '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="9" y1="4" x2="9" y2="22"/>',
    yearlevels: '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
    genders: '<circle cx="12" cy="8" r="5"/><path d="M12 13v8M9 18h6"/>',
    statuses: '<path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
    tracking: '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
    reports: '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    auditlog: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
    schedulechanges: '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M10 14l4 4M14 14l-4 4"/>',
    import: '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M7 10l5 5 5-5M12 15V3"/>',
    roles: '<path d="M12 2l8 4v6c0 5-3.5 9-8 10-4.5-1-8-5-8-10V6l8-4z"/><circle cx="12" cy="10" r="2.5"/><path d="M8 16c.8-1.6 2.3-2.5 4-2.5s3.2.9 4 2.5"/>',
    holidays: '<path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/><circle cx="12" cy="12" r="4"/>',
    notifications: '<path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/>',
};

// Admins with a staff role only see the sections their role allows
const permissions = computed(() => page.props.auth?.permissions || []);
const can = (permission) => !permission || permissions.value.includes(permission)
    || (permission === 'attendance.view' && permissions.value.includes('attendance.manage'));

const allNavigation = computed(() => [
    {
        key: 'main',
        label: null,
        items: [
            { name: __('Dashboard'), href: '/admin/dashboard', icon: 'dashboard' },
        ],
    },
    {
        key: 'academic',
        label: __('Academic'),
        items: [
            { name: __('Courses'),   href: '/admin/courses',   icon: 'courses', can: 'academic.manage' },
            { name: __('Subjects'),  href: '/admin/subjects',  icon: 'subjects', can: 'academic.manage' },
            { name: __('Classes'),   href: '/admin/classes',   icon: 'classes', can: 'academic.manage' },
            { name: __('Academic Years'), href: '/admin/academic-years', icon: 'academicYears', can: 'academic.manage' },
            { name: __('Semesters'), href: '/admin/semesters', icon: 'semesters', can: 'academic.manage' },
            { name: __('Holidays'),  href: '/admin/holidays',  icon: 'holidays', can: 'academic.manage' },
        ],
    },
    {
        key: 'scheduling',
        label: __('Scheduling'),
        items: [
            { name: __('Time Slots'), href: '/admin/time-slots', icon: 'timeslots', can: 'scheduling.manage' },
            { name: __('Schedules'),  href: '/admin/schedules',  icon: 'schedules', can: 'scheduling.manage' },
            { name: __('Schedule Changes'), href: '/admin/schedule-changes', icon: 'schedulechanges', can: 'scheduling.manage' },
        ],
    },
    {
        key: 'attendance',
        label: __('Attendance'),
        items: [
            { name: __('Attendance'),       href: '/admin/attendance',       icon: 'attendance', can: 'attendance.view' },
            { name: __('Student Tracking'), href: '/admin/student-tracking', icon: 'tracking', can: 'attendance.view' },
            { name: __('Statuses'),         href: '/admin/attendance-statuses', icon: 'statuses', can: 'attendance.manage' },
            { name: __('Reports'),          href: '/admin/reports',          icon: 'reports', can: 'attendance.view' },
        ],
    },
    {
        key: 'system',
        label: __('System'),
        items: [
            { name: __('Users'),         href: '/admin/users',         icon: 'users', can: 'users.manage' },
            { name: __('Import'),        href: '/admin/import',        icon: 'import', can: 'users.manage' },
            { name: __('Genders'),       href: '/admin/genders',       icon: 'genders', can: 'settings.manage' },
            { name: __('Year Levels'),   href: '/admin/year-levels',   icon: 'yearlevels', can: 'settings.manage' },
            { name: __('Notifications'), href: '/admin/notifications', icon: 'notifications', can: 'notifications.view' },
            { name: __('Audit Log'),     href: '/admin/audit-logs',    icon: 'auditlog', can: 'audit.view' },
            { name: __('Roles'),         href: '/admin/staff-roles',   icon: 'roles', can: 'settings.manage' },
        ],
    },
]);

const navigation = computed(() => allNavigation.value
    .map((group) => ({ ...group, items: group.items.filter((item) => can(item.can)
        && (item.href !== '/admin/staff-roles' || !page.props.auth?.user?.staff_role_id)) }))
    .filter((group) => group.items.length));

// Group collapse state — persisted; group containing the active page is always opened on load
const GROUPS_KEY = 'admin_sidebar_groups';
const groupState = ref(
    typeof window !== 'undefined' ? JSON.parse(localStorage.getItem(GROUPS_KEY) || '{}') : {}
);
const isGroupOpen = (key) => groupState.value[key] !== false;
const toggleGroup = (key) => {
    groupState.value = { ...groupState.value, [key]: !isGroupOpen(key) };
    if (typeof window !== 'undefined') localStorage.setItem(GROUPS_KEY, JSON.stringify(groupState.value));
};
const groupHasActive = (group) => group.items.some((item) => isActive(item.href));
watch(
    () => page.url,
    () => {
        const active = navigation.value.find(groupHasActive);
        if (active && !isGroupOpen(active.key)) toggleGroup(active.key);
    },
    { immediate: true },
)

function isActive(href) {
    const currentPath = page.url.split('?')[0];
    const hrefPath = href.split('?')[0];
    // Whole segments only: /admin/attendance must not match /admin/attendance-statuses
    return currentPath === hrefPath || currentPath.startsWith(hrefPath + '/');
}

const vClickOutside = {
    beforeMount(el, binding) {
        el.__clickOutside = (event) => { if (!(el === event.target || el.contains(event.target))) binding.value(event); };
        document.addEventListener('click', el.__clickOutside);
    },
    unmounted(el) { document.removeEventListener('click', el.__clickOutside); },
};
</script>
