<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Settings') }}</h2>
                <p class="text-sm text-slate-500 mt-1">{{ __('Configure your institution and system preferences') }}</p>
            </div>

            <div class="grid grid-cols-12 gap-6">
                <!-- Section nav -->
                <aside class="col-span-12 md:col-span-3">
                    <Card class="overflow-hidden">
                        <nav class="p-2">
                            <button
                                v-for="section in visibleSections"
                                :key="section.key"
                                type="button"
                                @click="setSection(section.key)"
                                :class="[
                                    'w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium transition-colors text-left',
                                    active === section.key
                                        ? 'bg-slate-900 text-white'
                                        : 'text-slate-600 hover:bg-slate-50',
                                ]"
                            >
                                <component :is="section.icon" class="w-4 h-4 shrink-0" />
                                {{ __(section.label) }}
                            </button>
                        </nav>
                    </Card>
                </aside>

                <!-- Section content -->
                <div class="col-span-12 md:col-span-9">
                    <!-- Profile (own form, posts to /admin/profile) -->
                    <div v-if="active === 'profile'" class="max-w-3xl">
                        <ProfileForm :user="page.props.auth.user" />
                    </div>

                    <form v-show="active !== 'profile'" @submit.prevent="submit" class="space-y-6">
                        <!-- General -->
                        <Card v-show="active === 'general'">
                            <CardContent class="p-8 space-y-5">
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('University Logo') }}</Label>
                                    <div class="flex items-center gap-4">
                                        <img v-if="logoPreview" :src="logoPreview" class="h-20 object-contain rounded-xl ring-2 ring-slate-100" />
                                        <div v-else class="h-20 w-20 bg-slate-100 flex items-center justify-center text-slate-400 text-xs rounded-xl">{{ __('No logo') }}</div>
                                        <Button as="label" variant="outline" class="cursor-pointer text-[13px]">
                                            <ImagePlus class="w-4 h-4" />
                                            {{ __('Upload') }}
                                            <input type="file" accept="image/*" @change="handleLogo" class="hidden" />
                                        </Button>
                                    </div>
                                </div>

                                <TranslatableInput
                                    v-model="form.university_name"
                                    :label="__('University Name')"
                                    :placeholder="{ en: 'e.g. BELTEI International University', km: 'ឧ. សាកលវិទ្យាល័យអន្តរជាតិ BELTEI', zh: '例如:BELTEI 国际大学' }"
                                />

                                <TranslatableRichText
                                    v-model="form.university_address"
                                    :label="__('Address')"
                                    :placeholder="__('Enter university address…')"
                                />

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Phone') }}</Label>
                                        <Input v-model="form.university_phone" type="text" />
                                    </div>
                                    <div>
                                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Email') }}</Label>
                                        <Input v-model="form.university_email" type="email" />
                                        <p v-if="form.errors.university_email" class="text-[12px] text-rose-500 mt-1">{{ form.errors.university_email }}</p>
                                    </div>
                                </div>

                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Website') }}</Label>
                                    <Input v-model="form.university_website" type="text" placeholder="https://beltei.edu.kh" />
                                </div>
                            </CardContent>
                        </Card>

                        <!-- Academic -->
                        <Card v-show="active === 'academic'">
                            <CardContent class="p-8 space-y-5">
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Late Threshold (minutes)') }}</Label>
                                    <Input v-model.number="form.late_threshold_minutes" type="number" min="0" max="120" />
                                    <p class="text-[12px] text-slate-400 mt-1">{{ __('Mark a student late if check-in is past this many minutes.') }}</p>
                                </div>
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Attendance Token Expiry (minutes)') }}</Label>
                                    <Input v-model.number="form.token_expiry_minutes" type="number" min="1" max="1440" />
                                    <p class="text-[12px] text-slate-400 mt-1">{{ __('Default validity for teacher-generated attendance tokens.') }}</p>
                                </div>
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Lock Attendance After (days)') }}</Label>
                                    <Input v-model.number="form.attendance_lock_days" type="number" min="0" max="365" />
                                    <p class="text-[12px] text-slate-400 mt-1">{{ __('Teachers cannot change records older than this. Admins can still edit them. 0 = never lock.') }}</p>
                                </div>
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Minimum Attendance (%)') }}</Label>
                                    <Input v-model.number="form.min_attendance_percent" type="number" min="0" max="100" />
                                    <p class="text-[12px] text-slate-400 mt-1">{{ __('Students below this are not eligible. A subject can set its own minimum.') }}</p>
                                </div>
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Warning Level (%)') }}</Label>
                                    <Input v-model.number="form.warning_percent" type="number" min="0" max="100" />
                                    <p class="text-[12px] text-slate-400 mt-1">{{ __('Students below this get a warning.') }}</p>
                                </div>
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Lates Per Absence') }}</Label>
                                    <Input v-model.number="form.lates_per_absence" type="number" min="0" max="50" />
                                    <p class="text-[12px] text-slate-400 mt-1">{{ __('Every N lates count as one absence in the rate. 0 = off.') }}</p>
                                </div>
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Alert After (sessions)') }}</Label>
                                    <Input v-model.number="form.alert_min_sessions" type="number" min="1" max="50" />
                                    <p class="text-[12px] text-slate-400 mt-1">{{ __('Low-attendance alerts start once a student has this many sessions in a subject.') }}</p>
                                </div>
                                <label class="flex items-start gap-2.5 text-[13px] text-slate-700 cursor-pointer select-none md:col-span-2">
                                    <input v-model="form.attendance_alerts_enabled" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 accent-slate-900" />
                                    <span>{{ __('Send low-attendance alerts') }}<span class="block text-[12px] text-slate-400">{{ __('Notify the student and teacher at the warning level, and also the homeroom teacher and admins below the minimum.') }}</span></span>
                                </label>
                            </CardContent>
                        </Card>

                        <!-- Localization -->
                        <Card v-show="active === 'localization'">
                            <CardContent class="p-8 space-y-5">
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-2">{{ __('Enabled Languages') }}</Label>
                                    <p class="text-[12px] text-slate-400 mb-3">{{ __('Disabled languages will be hidden everywhere — translation tabs, language switcher, student & teacher portals. English is always enabled as a fallback.') }}</p>
                                    <div class="space-y-2">
                                        <label
                                            v-for="lang in allLanguages"
                                            :key="lang.code"
                                            class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3 cursor-pointer hover:bg-slate-50 transition-colors"
                                            :class="{ 'opacity-60 cursor-not-allowed': lang.code === 'en' }"
                                        >
                                            <div class="flex items-center gap-3">
                                                <span class="inline-flex items-center justify-center min-w-[36px] px-2 py-1 rounded-md bg-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-700">{{ lang.code }}</span>
                                                <span class="text-[13px] font-medium text-slate-700">{{ lang.name }}</span>
                                                <span v-if="lang.code === 'en'" class="text-[11px] text-slate-400">{{ __('Always on') }}</span>
                                            </div>
                                            <button
                                                type="button"
                                                @click="toggleLanguage(lang.code)"
                                                :disabled="lang.code === 'en'"
                                                :class="[
                                                    'relative inline-flex h-6 w-11 items-center rounded-full transition-colors',
                                                    form.enabled_languages.includes(lang.code) ? 'bg-slate-900' : 'bg-slate-200',
                                                    lang.code === 'en' ? 'cursor-not-allowed' : '',
                                                ]"
                                            >
                                                <span
                                                    :class="[
                                                        'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                                        form.enabled_languages.includes(lang.code) ? 'translate-x-6' : 'translate-x-1',
                                                    ]"
                                                />
                                            </button>
                                        </label>
                                    </div>
                                </div>

                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Default Language') }}</Label>
                                    <Select v-model="form.default_language">
                                        <SelectTrigger class="w-full">
                                            <SelectValue :placeholder="__('Select language')" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="lang in allLanguages.filter((language) => form.enabled_languages.includes(language.code))"
                                                :key="lang.code"
                                                :value="lang.code"
                                            >{{ lang.name }}</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <!-- Teacher portal languages -->
                                <div class="pt-4 border-t border-slate-100">
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-2">{{ __('Teacher Portal Languages') }}</Label>
                                    <p class="text-[12px] text-slate-400 mb-3">{{ __('Languages teachers can switch to in the teacher portal.') }}</p>
                                    <div class="space-y-2">
                                        <label
                                            v-for="lang in allLanguages"
                                            :key="`teacher-${lang.code}`"
                                            class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3 cursor-pointer hover:bg-slate-50 transition-colors"
                                            :class="{ 'opacity-60 cursor-not-allowed': lang.code === 'en' }"
                                        >
                                            <div class="flex items-center gap-3">
                                                <span class="inline-flex items-center justify-center min-w-[36px] px-2 py-1 rounded-md bg-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-700">{{ lang.code }}</span>
                                                <span class="text-[13px] font-medium text-slate-700">{{ lang.name }}</span>
                                                <span v-if="lang.code === 'en'" class="text-[11px] text-slate-400">{{ __('Always on') }}</span>
                                            </div>
                                            <button
                                                type="button"
                                                @click="togglePortalLanguage('teacher', lang.code)"
                                                :disabled="lang.code === 'en'"
                                                :class="[
                                                    'relative inline-flex h-6 w-11 items-center rounded-full transition-colors',
                                                    form.teacher_enabled_languages.includes(lang.code) ? 'bg-slate-900' : 'bg-slate-200',
                                                    lang.code === 'en' ? 'cursor-not-allowed' : '',
                                                ]"
                                            >
                                                <span :class="[
                                                    'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                                    form.teacher_enabled_languages.includes(lang.code) ? 'translate-x-6' : 'translate-x-1',
                                                ]" />
                                            </button>
                                        </label>
                                    </div>
                                </div>

                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Teacher Default Language') }}</Label>
                                    <Select v-model="form.teacher_default_language">
                                        <SelectTrigger class="w-full">
                                            <SelectValue :placeholder="__('Select language')" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="lang in allLanguages.filter((language) => form.teacher_enabled_languages.includes(language.code))"
                                                :key="`teacher-default-${lang.code}`"
                                                :value="lang.code"
                                            >{{ lang.name }}</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <!-- Student portal languages -->
                                <div class="pt-4 border-t border-slate-100">
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-2">{{ __('Student Portal Languages') }}</Label>
                                    <p class="text-[12px] text-slate-400 mb-3">{{ __('Languages students can switch to in the student portal.') }}</p>
                                    <div class="space-y-2">
                                        <label
                                            v-for="lang in allLanguages"
                                            :key="`student-${lang.code}`"
                                            class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3 cursor-pointer hover:bg-slate-50 transition-colors"
                                            :class="{ 'opacity-60 cursor-not-allowed': lang.code === 'en' }"
                                        >
                                            <div class="flex items-center gap-3">
                                                <span class="inline-flex items-center justify-center min-w-[36px] px-2 py-1 rounded-md bg-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-700">{{ lang.code }}</span>
                                                <span class="text-[13px] font-medium text-slate-700">{{ lang.name }}</span>
                                                <span v-if="lang.code === 'en'" class="text-[11px] text-slate-400">{{ __('Always on') }}</span>
                                            </div>
                                            <button
                                                type="button"
                                                @click="togglePortalLanguage('student', lang.code)"
                                                :disabled="lang.code === 'en'"
                                                :class="[
                                                    'relative inline-flex h-6 w-11 items-center rounded-full transition-colors',
                                                    form.student_enabled_languages.includes(lang.code) ? 'bg-slate-900' : 'bg-slate-200',
                                                    lang.code === 'en' ? 'cursor-not-allowed' : '',
                                                ]"
                                            >
                                                <span :class="[
                                                    'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                                    form.student_enabled_languages.includes(lang.code) ? 'translate-x-6' : 'translate-x-1',
                                                ]" />
                                            </button>
                                        </label>
                                    </div>
                                </div>

                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Student Default Language') }}</Label>
                                    <Select v-model="form.student_default_language">
                                        <SelectTrigger class="w-full">
                                            <SelectValue :placeholder="__('Select language')" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="lang in allLanguages.filter((language) => form.student_enabled_languages.includes(language.code))"
                                                :key="`student-default-${lang.code}`"
                                                :value="lang.code"
                                            >{{ lang.name }}</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Timezone') }}</Label>
                                    <Select v-model="form.timezone">
                                        <SelectTrigger class="w-full">
                                            <SelectValue :placeholder="__('Select timezone')" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="tz in timezones" :key="tz" :value="tz">{{ tz }}</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Date Format') }}</Label>
                                    <Select v-model="form.date_format">
                                        <SelectTrigger class="w-full">
                                            <SelectValue :placeholder="__('Select date format')" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="dateFormat in dateFormats" :key="dateFormat.value" :value="dateFormat.value">{{ dateFormat.label }}</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </CardContent>
                        </Card>

                        <!-- Telegram -->
                        <Card v-show="active === 'telegram'">
                            <CardContent class="p-8 space-y-5">
                                <div class="rounded-lg bg-slate-50 px-4 py-3 text-[13px] text-slate-600 leading-relaxed">
                                    {{ __('Send every notification (absences, alerts, excuse decisions, schedule changes) to Telegram too. Create a bot with @BotFather, paste its token here, then each user presses "Connect Telegram" on their profile.') }}
                                </div>
                                <label class="flex items-center gap-2.5 text-[13px] text-slate-700 cursor-pointer select-none">
                                    <input v-model="form.telegram_enabled" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-slate-900" />
                                    {{ __('Enable Telegram notifications') }}
                                </label>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <div>
                                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Bot Token') }}</Label>
                                        <Input v-model="form.telegram_bot_token" type="password" autocomplete="off" :placeholder="settings.telegram_token_set ? __('Saved — leave blank to keep') : '123456:ABC-DEF...'" />
                                        <p v-if="form.errors.telegram_bot_token" class="text-[12px] text-rose-500 mt-1">{{ form.errors.telegram_bot_token }}</p>
                                    </div>
                                    <div>
                                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Bot Username') }}</Label>
                                        <Input v-model="form.telegram_bot_username" :placeholder="__('e.g. websams_bot')" />
                                        <p class="text-[12px] text-slate-400 mt-1">{{ __('Filled in automatically by "Test connection".') }}</p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <Button type="button" variant="outline" :disabled="!settings.telegram_token_set || telegramBusy" @click="telegramAction('admin.settings.telegram.test')">{{ __('Test connection') }}</Button>
                                    <Button type="button" variant="outline" :disabled="!settings.telegram_token_set || telegramBusy" @click="telegramAction('admin.settings.telegram.webhook')">{{ __('Set webhook') }}</Button>
                                </div>
                                <p class="text-[12px] text-slate-400">
                                    {{ __('Webhook URL') }}: <span class="font-mono">{{ settings.telegram_webhook_url }}</span>.
                                    {{ __('On a local machine Telegram cannot reach, run') }} <span class="font-mono">php artisan telegram:poll --loop</span>.
                                </p>
                                <div class="border-t border-slate-100 pt-4">
                                    <p class="text-[13px] font-medium text-slate-700 mb-2">{{ __('Your Telegram') }}</p>
                                    <div v-if="settings.telegram_connected" class="flex items-center gap-3">
                                        <span class="text-[13px] text-emerald-700">✓ {{ __('Connected') }}</span>
                                        <Button type="button" variant="ghost" size="sm" :disabled="telegramBusy" @click="telegramAction('admin.settings.telegram.disconnect', 'delete')">{{ __('Disconnect') }}</Button>
                                    </div>
                                    <div v-else-if="settings.telegram_link" class="flex flex-wrap items-center gap-2">
                                        <Button as-child size="sm"><a :href="settings.telegram_link" target="_blank" rel="noopener">{{ __('Connect Telegram') }}</a></Button>
                                        <Button type="button" variant="outline" size="sm" :disabled="telegramBusy" @click="telegramAction('admin.settings.telegram.check')">{{ __('Check') }}</Button>
                                    </div>
                                    <p v-else class="text-[12px] text-slate-400">{{ __('Save the bot token and username, and enable Telegram, to connect.') }}</p>
                                </div>
                            </CardContent>
                        </Card>

                        <!-- Appearance -->
                        <Card v-show="active === 'appearance'">
                            <CardContent class="p-8 space-y-5">
                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Primary Color') }}</Label>
                                    <div class="flex items-center gap-3">
                                        <input
                                            v-model="form.theme_primary_color"
                                            type="color"
                                            class="h-10 w-14 rounded-lg border border-slate-200 cursor-pointer bg-white"
                                        />
                                        <Input v-model="form.theme_primary_color" type="text" placeholder="#D4A017" class="w-32" />
                                        <div
                                            class="h-10 w-10 rounded-lg ring-2 ring-slate-100"
                                            :style="{ background: form.theme_primary_color }"
                                        />
                                    </div>
                                    <p v-if="form.errors.theme_primary_color" class="text-[12px] text-rose-500 mt-1">{{ form.errors.theme_primary_color }}</p>
                                </div>

                                <div class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3">
                                    <div>
                                        <Label class="text-[13px] font-medium text-slate-700">{{ __('Dark Mode by Default') }}</Label>
                                        <p class="text-[12px] text-slate-400 mt-0.5">{{ __('New users will start in dark mode.') }}</p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="form.dark_mode_default = !form.dark_mode_default"
                                        :class="[
                                            'relative inline-flex h-6 w-11 items-center rounded-full transition-colors',
                                            form.dark_mode_default ? 'bg-slate-900' : 'bg-slate-200',
                                        ]"
                                    >
                                        <span
                                            :class="[
                                                'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                                form.dark_mode_default ? 'translate-x-6' : 'translate-x-1',
                                            ]"
                                        />
                                    </button>
                                </div>

                                <div>
                                    <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Favicon') }}</Label>
                                    <div class="flex items-center gap-4">
                                        <img v-if="faviconPreview" :src="faviconPreview" class="h-12 w-12 object-contain rounded-lg ring-2 ring-slate-100 bg-white" />
                                        <div v-else class="h-12 w-12 bg-slate-100 flex items-center justify-center text-slate-400 text-xs rounded-lg">{{ __('None') }}</div>
                                        <Button as="label" variant="outline" class="cursor-pointer text-[13px]">
                                            <ImagePlus class="w-4 h-4" />
                                            {{ __('Upload') }}
                                            <input type="file" accept="image/png,image/x-icon,image/svg+xml" @change="handleFavicon" class="hidden" />
                                        </Button>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        <div class="flex justify-end">
                            <Button type="submit" :disabled="form.processing">
                                <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                                <Check v-else class="w-4 h-4" />
                                {{ form.processing ? __('Saving…') : __('Save Settings') }}
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { useForm, usePage, router } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import { Building2, GraduationCap, Globe, Palette, ImagePlus, Loader2, Check, UserRound, Send } from 'lucide-vue-next'
import ProfileForm from '@/Components/Forms/ProfileForm.vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Input } from '@/Components/ui/input'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { Card, CardContent } from '@/Components/ui/card'
import { Select, SelectTrigger, SelectContent, SelectItem, SelectValue } from '@/Components/ui/select'
import TranslatableInput from '@/Components/Forms/TranslatableInput.vue'
import TranslatableRichText from '@/Components/Forms/TranslatableRichText.vue'
import { __ } from '@/Composables/useTranslate'

const props = defineProps({ settings: Object })
const page = usePage()

const sections = [
    { key: 'general',      label: 'General',      icon: Building2 },
    { key: 'academic',     label: 'Academic',     icon: GraduationCap },
    { key: 'localization', label: 'Localization', icon: Globe },
    { key: 'telegram',     label: 'Telegram',     icon: Send },
    { key: 'appearance',   label: 'Appearance',   icon: Palette },
    { key: 'profile',      label: 'Profile',      icon: UserRound },
]

// Admins whose staff role lacks settings.manage only get their own Profile
const canManage = (page.props.auth?.permissions || []).includes('settings.manage')
const visibleSections = canManage ? sections : sections.filter((section) => section.key === 'profile')
const validSections = visibleSections.map((section) => section.key)
const initialSection = () => {
    const q = new URLSearchParams(usePage().url.split('?')[1] || '')
    const s = q.get('section')
    return validSections.includes(s) ? s : validSections[0]
}

const active = ref(initialSection())

const setSection = (key) => {
    active.value = key
    if (typeof window !== 'undefined' && window.history?.replaceState) {
        const url = new URL(window.location.href)
        url.searchParams.set('section', key)
        window.history.replaceState({}, '', url)
    }
}

const telegramBusy = ref(false)
const telegramAction = (name, method = 'post') => {
    telegramBusy.value = true
    const options = { preserveScroll: true, preserveState: true, onFinish: () => { telegramBusy.value = false } }
    if (method === 'delete') {
        router.delete(route(name), options)
        return
    }
    router[method](route(name), {}, options)
}

const emptyTranslations = () => ({ en: '', km: '', zh: '' })
const readTranslations = (value) => value && typeof value === 'object' ? { ...emptyTranslations(), ...value } : emptyTranslations()

const form = useForm({
    _method: 'PUT',
    university_name:        readTranslations(props.settings.university_name),
    university_address:     readTranslations(props.settings.university_address),
    university_phone:       props.settings.university_phone || '',
    university_email:       props.settings.university_email || '',
    university_website:     props.settings.university_website || '',
    university_logo:        null,
    favicon:                null,
    late_threshold_minutes: props.settings.late_threshold_minutes ?? 10,
    token_expiry_minutes:   props.settings.token_expiry_minutes ?? 30,
    attendance_lock_days:   props.settings.attendance_lock_days ?? 0,
    min_attendance_percent: props.settings.min_attendance_percent ?? 80,
    warning_percent:        props.settings.warning_percent ?? 85,
    lates_per_absence:      props.settings.lates_per_absence ?? 0,
    attendance_alerts_enabled: props.settings.attendance_alerts_enabled ?? true,
    alert_min_sessions:     props.settings.alert_min_sessions ?? 3,
    telegram_enabled:       props.settings.telegram_enabled ?? false,
    telegram_bot_username:  props.settings.telegram_bot_username || '',
    telegram_bot_token:     '',
    default_language:       props.settings.default_language || 'en',
    enabled_languages:      Array.isArray(props.settings.enabled_languages) && props.settings.enabled_languages.length ? [...props.settings.enabled_languages] : ['en', 'km', 'zh'],
    teacher_default_language: props.settings.teacher_default_language || props.settings.default_language || 'en',
    teacher_enabled_languages: Array.isArray(props.settings.teacher_enabled_languages) && props.settings.teacher_enabled_languages.length ? [...props.settings.teacher_enabled_languages] : ['en', 'km', 'zh'],
    student_default_language: props.settings.student_default_language || props.settings.default_language || 'en',
    student_enabled_languages: Array.isArray(props.settings.student_enabled_languages) && props.settings.student_enabled_languages.length ? [...props.settings.student_enabled_languages] : ['en', 'km', 'zh'],
    timezone:               props.settings.timezone || 'UTC',
    date_format:            props.settings.date_format || 'Y-m-d',
    theme_primary_color:    props.settings.theme_primary_color || '#D4A017',
    dark_mode_default:      !!props.settings.dark_mode_default,
})

watch(() => props.settings.telegram_bot_username, (username) => {
    form.telegram_bot_username = username || ''
})

const logoPreview = ref(props.settings.university_logo ? `/storage/${props.settings.university_logo}` : null)
const faviconPreview = ref(props.settings.favicon ? `/storage/${props.settings.favicon}` : null)

const handleLogo = (event) => {
    const file = event.target.files[0]
    form.university_logo = file
    if (file) {
        const r = new FileReader()
        r.onload = (ev) => { logoPreview.value = ev.target.result }
        r.readAsDataURL(file)
    }
}

const handleFavicon = (event) => {
    const file = event.target.files[0]
    form.favicon = file
    if (file) {
        const r = new FileReader()
        r.onload = (ev) => { faviconPreview.value = ev.target.result }
        r.readAsDataURL(file)
    }
}

const allLanguages = [
    { code: 'en', name: 'English' },
    { code: 'km', name: 'ខ្មែរ (Khmer)' },
    { code: 'zh', name: '中文 (Chinese)' },
]

const toggleLanguage = (code) => {
    if (code === 'en') return
    const list = form.enabled_languages.includes(code)
        ? form.enabled_languages.filter((languageCode) => languageCode !== code)
        : [...form.enabled_languages, code]
    form.enabled_languages = list
    if (!list.includes(form.default_language)) {
        form.default_language = list[0] ?? 'en'
    }
}

const togglePortalLanguage = (portal, code) => {
    if (code === 'en') return
    const enabledKey = `${portal}_enabled_languages`
    const defaultKey = `${portal}_default_language`
    const current = form[enabledKey] ?? []
    const list = current.includes(code) ? current.filter((languageCode) => languageCode !== code) : [...current, code]
    form[enabledKey] = list
    if (!list.includes(form[defaultKey])) {
        form[defaultKey] = list[0] ?? 'en'
    }
}

const timezones = ['UTC', 'Asia/Phnom_Penh', 'Asia/Bangkok', 'Asia/Singapore', 'Asia/Shanghai', 'Asia/Tokyo', 'Europe/London', 'America/New_York', 'America/Los_Angeles']

const dateFormats = computed(() => {
    const now = new Date()
    const samples = [
        { value: 'Y-m-d',       label: now.toISOString().slice(0, 10) + '  (YYYY-MM-DD)' },
        { value: 'd/m/Y',       label: now.toLocaleDateString('en-GB') + '  (DD/MM/YYYY)' },
        { value: 'm/d/Y',       label: now.toLocaleDateString('en-US') + '  (MM/DD/YYYY)' },
        { value: 'd M Y',       label: now.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + '  (DD MMM YYYY)' },
    ]
    return samples
})

const submit = () => {
    form.post('/admin/settings', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => { form.telegram_bot_token = '' },
        onError: () => { toast.error(__('Failed to save settings')) },
    })
}
</script>
