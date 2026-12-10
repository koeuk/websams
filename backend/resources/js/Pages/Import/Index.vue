<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Import') }}</h2>
                <p class="text-sm text-slate-500 mt-1">{{ __('Add or update many users and enrollments at once from a CSV file') }}</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card v-for="kind in kinds" :key="kind.type">
                    <CardContent class="p-6 space-y-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="text-base font-semibold text-slate-900">{{ kind.title }}</h3>
                                <p class="text-[13px] text-slate-500 mt-1">{{ kind.description }}</p>
                            </div>
                            <Button variant="outline" size="sm" as-child>
                                <a :href="route('admin.import.template', kind.type)" class="flex items-center gap-1.5 whitespace-nowrap">
                                    <Download class="w-3.5 h-3.5" /> {{ __('Template') }}
                                </a>
                            </Button>
                        </div>

                        <div class="rounded-lg bg-slate-50 px-3 py-2.5 text-[12px] text-slate-500">
                            <span class="font-semibold text-slate-600">{{ __('Columns') }}:</span>
                            <span class="font-mono"> {{ columns[kind.type].join(', ') }}</span>
                        </div>
                        <ul class="text-[12px] text-slate-500 list-disc pl-4 space-y-0.5">
                            <li v-for="tip in kind.tips" :key="tip">{{ tip }}</li>
                        </ul>

                        <label class="flex flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed px-4 py-6 text-center cursor-pointer transition-colors"
                            :class="files[kind.type] ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-200 hover:border-slate-300'">
                            <FileSpreadsheet class="w-7 h-7" :class="files[kind.type] ? 'text-emerald-600' : 'text-slate-300'" />
                            <span class="text-[13px] font-medium text-slate-700">{{ files[kind.type]?.name || __('Choose a CSV file') }}</span>
                            <span class="text-[11px] text-slate-400">{{ __('Excel / Google Sheets: File → Save as / Download → CSV (UTF-8)') }}</span>
                            <input type="file" accept=".csv,text/csv" class="hidden" @change="(event) => pick(kind.type, event)" />
                        </label>

                        <div class="flex gap-2">
                            <Button variant="outline" class="flex-1" :disabled="!files[kind.type] || busy" @click="run(kind.type, true)">
                                <Loader2 v-if="busy === kind.type + '-check'" class="w-4 h-4 animate-spin" />
                                {{ __('Check only') }}
                            </Button>
                            <Button class="flex-1" :disabled="!files[kind.type] || busy" @click="run(kind.type, false)">
                                <Loader2 v-if="busy === kind.type + '-import'" class="w-4 h-4 animate-spin" />
                                {{ __('Import') }}
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Result of the last run -->
            <Card v-if="result" class="mt-6 overflow-hidden">
                <CardContent class="p-6">
                    <div class="flex flex-wrap items-center gap-3 mb-4">
                        <h3 class="text-base font-semibold text-slate-900">
                            {{ result.dry_run ? __('Check result') : __('Import result') }} · {{ result.type === 'users' ? __('Users') : __('Enrollments') }}
                        </h3>
                        <Badge v-if="result.dry_run" class="border-0 bg-amber-50 text-amber-700">{{ __('Nothing saved') }}</Badge>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
                        <div v-for="stat in stats" :key="stat.label" class="rounded-lg border border-slate-100 px-4 py-3">
                            <p class="text-[12px] text-slate-500">{{ stat.label }}</p>
                            <p class="text-xl font-bold" :class="stat.class">{{ stat.value }}</p>
                        </div>
                    </div>
                    <div v-if="result.errors.length" class="rounded-lg border border-rose-100 overflow-hidden">
                        <table class="w-full text-[13px]">
                            <thead class="bg-rose-50 text-rose-700 text-[12px]">
                                <tr><th class="text-left font-medium px-3 py-2 w-20">{{ __('Row') }}</th><th class="text-left font-medium px-3 py-2">{{ __('Problem') }}</th></tr>
                            </thead>
                            <tbody>
                                <tr v-for="error in result.errors" :key="error.row" class="border-t border-rose-50 align-top">
                                    <td class="px-3 py-2 font-mono text-slate-600">{{ error.row }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ error.messages.join(' ') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-[13px] text-emerald-700">{{ __('No problems found.') }}</p>
                </CardContent>
            </Card>
        </div>
    </AdminLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { Download, FileSpreadsheet, Loader2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import { Card, CardContent } from '@/Components/ui/card';
import { __ } from '@/Composables/useTranslate';

const props = defineProps({ columns: Object, defaultPassword: String, canImportEnrollments: Boolean });

const kinds = computed(() => [
    {
        type: 'users',
        title: __('Users'),
        description: __('Students, teachers and admins. Existing emails are updated.'),
        tips: [
            __('Required: role, name, email.'),
            __('New users without a password get {password}.', { password: props.defaultPassword }),
            __('course_code is the course code, e.g. CS. Empty cells keep current values.'),
        ],
    },
    {
        type: 'enrollments',
        title: __('Enrollments'),
        description: __('Put students into classes.'),
        tips: [
            __('student: email or ID number. class: class ID or exact name.'),
            __('status: active (default), dropped, transferred or completed.'),
            __('Class capacity is respected.'),
        ],
    },
].filter((kind) => kind.type !== 'enrollments' || props.canImportEnrollments));

const files = reactive({ users: null, enrollments: null });
const pick = (type, event) => { files[type] = event.target.files?.[0] || null; };

const page = usePage();
const result = computed(() => page.props.flash?.importResult);
const stats = computed(() => result.value ? [
    { label: __('Rows'), value: result.value.total, class: 'text-slate-900' },
    { label: result.value.dry_run ? __('Would create') : __('Created'), value: result.value.created, class: 'text-emerald-600' },
    { label: result.value.dry_run ? __('Would update') : __('Updated'), value: result.value.updated, class: 'text-blue-600' },
    { label: __('With errors'), value: result.value.skipped, class: result.value.skipped ? 'text-rose-600' : 'text-slate-400' },
] : []);

const busy = ref('');
const run = (type, dryRun) => {
    busy.value = `${type}-${dryRun ? 'check' : 'import'}`;
    router.post(route('admin.import.store'), { type, file: files[type], dry_run: dryRun }, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => { busy.value = ''; },
    });
};
</script>
