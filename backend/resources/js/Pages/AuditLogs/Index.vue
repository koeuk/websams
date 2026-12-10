<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Audit Log') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Who changed what, and when') }}</p>
                </div>
            </div>

            <Card class="overflow-hidden">
                <!-- Filters -->
                <CardContent class="p-4 border-b border-slate-100 bg-slate-50/40">
                    <div class="flex flex-wrap gap-3 items-end">
                        <div class="flex-1 min-w-[220px]">
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Search') }}</label>
                            <Input v-model="search" type="text" :placeholder="__('Search record, user or IP...')" @keyup.enter="applyFilters()" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Action') }}</label>
                            <FilterCombobox v-model="actionFilter" :options="actionOptions" :placeholder="__('All Actions')" @update:model-value="applyFilters()" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Record Type') }}</label>
                            <FilterCombobox v-model="typeFilter" :options="typeOptions" :placeholder="__('All Types')" @update:model-value="applyFilters()" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('User') }}</label>
                            <FilterCombobox v-model="userFilter" :options="userOptions" :placeholder="__('All Users')" @update:model-value="applyFilters()" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('From') }}</label>
                            <DatePicker v-model="dateFrom" :placeholder="__('Start date')" @update:model-value="applyFilters()" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('To') }}</label>
                            <DatePicker v-model="dateTo" :placeholder="__('End date')" @update:model-value="applyFilters()" />
                        </div>
                        <Button v-if="hasFilters" variant="ghost" @click="clearFilters">{{ __('Clear') }}</Button>
                    </div>
                </CardContent>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ __('Time') }}</TableHead>
                            <TableHead>{{ __('User') }}</TableHead>
                            <TableHead>{{ __('Action') }}</TableHead>
                            <TableHead>{{ __('Record') }}</TableHead>
                            <TableHead>{{ __('Changes') }}</TableHead>
                            <TableHead>{{ __('IP Address') }}</TableHead>
                            <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="log in logs.data" :key="log.id" class="cursor-pointer" @click="viewing = log">
                            <TableCell class="whitespace-nowrap text-[13px]">
                                <div class="text-slate-900">{{ formatDate(log.created_at) }}</div>
                                <div class="text-[12px] text-slate-400">{{ formatTime(log.created_at) }}</div>
                            </TableCell>
                            <TableCell class="text-[13px]">{{ log.user_name || __('System') }}</TableCell>
                            <TableCell>
                                <Badge class="border-0 capitalize" :class="actionClass(log.action)">{{ __(actionLabel(log.action)) }}</Badge>
                            </TableCell>
                            <TableCell class="text-[13px]">
                                <div class="font-medium text-slate-900">{{ log.label || '-' }}</div>
                                <div v-if="log.type" class="text-[12px] text-slate-400">{{ __(log.type) }} #{{ log.subject_id }}</div>
                            </TableCell>
                            <TableCell class="text-[12px] text-slate-500 max-w-[260px] truncate">{{ changedFields(log) }}</TableCell>
                            <TableCell class="font-mono text-[12px] text-slate-500">{{ log.ip_address || '-' }}</TableCell>
                            <TableCell class="text-right" @click.stop>
                                <Button variant="ghost" size="sm" @click="viewing = log"><Eye class="w-4 h-4" /></Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="!logs.data?.length">
                            <TableCell colspan="7" class="p-0">
                                <Empty class="border-0 rounded-none">
                                    <EmptyHeader>
                                        <EmptyMedia variant="icon"><ShieldCheck class="w-6 h-6" /></EmptyMedia>
                                        <EmptyTitle>{{ __('No activity') }}</EmptyTitle>
                                        <EmptyDescription>{{ __('Changes will appear here as people use the system.') }}</EmptyDescription>
                                    </EmptyHeader>
                                </Empty>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <Pagination :pagination="logs" />
            </Card>

            <!-- Details -->
            <ModalForm :open="!!viewing" :title="__('Activity Details')" @update:open="(v) => { if (!v) viewing = null }">
                <div v-if="viewing" class="space-y-4">
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-[13px]">
                        <div><dt class="text-slate-400 text-[12px]">{{ __('Time') }}</dt><dd class="text-slate-900">{{ formatDate(viewing.created_at) }} {{ formatTime(viewing.created_at) }}</dd></div>
                        <div><dt class="text-slate-400 text-[12px]">{{ __('User') }}</dt><dd class="text-slate-900">{{ viewing.user_name || __('System') }}</dd></div>
                        <div><dt class="text-slate-400 text-[12px]">{{ __('Action') }}</dt><dd><Badge class="border-0 capitalize" :class="actionClass(viewing.action)">{{ __(actionLabel(viewing.action)) }}</Badge></dd></div>
                        <div><dt class="text-slate-400 text-[12px]">{{ __('Record') }}</dt><dd class="text-slate-900">{{ viewing.label || '-' }}<span v-if="viewing.type" class="text-slate-400"> · {{ __(viewing.type) }} #{{ viewing.subject_id }}</span></dd></div>
                        <div><dt class="text-slate-400 text-[12px]">{{ __('IP Address') }}</dt><dd class="font-mono text-slate-700">{{ viewing.ip_address || '-' }}</dd></div>
                        <div class="col-span-2"><dt class="text-slate-400 text-[12px]">{{ __('Device') }}</dt><dd class="text-slate-600 text-[12px] break-all">{{ viewing.user_agent || '-' }}</dd></div>
                    </dl>

                    <div v-if="diffRows.length" class="rounded-lg border border-slate-200 overflow-hidden">
                        <table class="w-full text-[13px]">
                            <thead class="bg-slate-50 text-slate-500 text-[12px]">
                                <tr>
                                    <th class="text-left font-medium px-3 py-2 w-1/4">{{ __('Field') }}</th>
                                    <th class="text-left font-medium px-3 py-2">{{ __('Before') }}</th>
                                    <th class="text-left font-medium px-3 py-2">{{ __('After') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in diffRows" :key="row.field" class="border-t border-slate-100 align-top">
                                    <td class="px-3 py-2 font-mono text-[12px] text-slate-600">{{ row.field }}</td>
                                    <td class="px-3 py-2 text-rose-700 break-all">{{ row.before }}</td>
                                    <td class="px-3 py-2 text-emerald-700 break-all">{{ row.after }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-[13px] text-slate-400">{{ __('No field changes recorded.') }}</p>
                </div>
                <template #footer>
                    <Button v-if="viewing?.type_full" variant="outline" type="button" @click="showHistory(viewing)">{{ __('Full history of this record') }}</Button>
                    <Button type="button" @click="viewing = null">{{ __('Close') }}</Button>
                </template>
            </ModalForm>
        </div>
    </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { Eye, ShieldCheck } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalForm from '@/Components/ModalForm.vue';
import DatePicker from '@/Components/DatePicker.vue';
import FilterCombobox from '@/Components/FilterCombobox.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Badge } from '@/Components/ui/badge';
import { Card, CardContent } from '@/Components/ui/card';
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/Components/ui/table';
import { Empty, EmptyHeader, EmptyMedia, EmptyTitle, EmptyDescription } from '@/Components/ui/empty';
import { __ } from '@/Composables/useTranslate';

const props = defineProps({
    logs: Object,
    filters: { type: [Object, Array], default: () => ({}) },
    actions: Array,
    types: Array,
    users: Array,
});

const search = ref(props.filters.search || '');
const actionFilter = ref(props.filters.action || '');
const typeFilter = ref(props.filters.type || '');
const userFilter = ref(props.filters.user_id || '');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const subjectId = ref(props.filters.auditable_id || '');

const actionLabel = (action) => action.replace(/_/g, ' ');
const actionOptions = computed(() => props.actions.map((a) => ({ value: a, label: __(actionLabel(a)) })));
const typeOptions = computed(() => props.types.map((t) => ({ value: t.value, label: __(t.label) })));
const userOptions = computed(() => props.users.map((u) => ({ value: u.id, label: `${u.name} (${__(u.role)})` })));

const hasFilters = computed(() => !!(search.value || actionFilter.value || typeFilter.value || userFilter.value || dateFrom.value || dateTo.value || subjectId.value));

const applyFilters = () => {
    router.get('/admin/audit-logs', {
        filter: {
            search: search.value || undefined,
            action: actionFilter.value || undefined,
            type: typeFilter.value || undefined,
            user_id: userFilter.value || undefined,
            auditable_id: subjectId.value || undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        },
    }, { preserveState: true, preserveScroll: true });
};

const clearFilters = () => {
    search.value = actionFilter.value = typeFilter.value = userFilter.value = dateFrom.value = dateTo.value = subjectId.value = '';
    applyFilters();
};

const showHistory = (log) => {
    typeFilter.value = log.type_full;
    subjectId.value = log.subject_id;
    search.value = actionFilter.value = userFilter.value = dateFrom.value = dateTo.value = '';
    viewing.value = null;
    applyFilters();
};

const actionClass = (action) => ({
    created: 'bg-emerald-50 text-emerald-700',
    updated: 'bg-blue-50 text-blue-700',
    deleted: 'bg-rose-50 text-rose-700',
    force_deleted: 'bg-rose-100 text-rose-800',
    restored: 'bg-teal-50 text-teal-700',
    locked: 'bg-slate-200 text-slate-800',
    unlocked: 'bg-slate-100 text-slate-700',
    approved: 'bg-emerald-50 text-emerald-700',
    rejected: 'bg-amber-50 text-amber-700',
    login: 'bg-indigo-50 text-indigo-700',
    logout: 'bg-slate-100 text-slate-600',
    login_failed: 'bg-rose-50 text-rose-700',
}[action] || 'bg-slate-100 text-slate-700');

const formatDate = (d) => d ? new Date(d).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) : '-';
const formatTime = (d) => d ? new Date(d).toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit', second: '2-digit' }) : '';

const fields = (log) => [...new Set([...Object.keys(log.old_values || {}), ...Object.keys(log.new_values || {})])];
const changedFields = (log) => fields(log).join(', ') || '-';

const show = (value) => {
    if (value === null || value === undefined || value === '') return '—';
    if (typeof value === 'object') return Object.values(value).filter(Boolean).join(' / ') || JSON.stringify(value);
    if (typeof value === 'boolean') return value ? __('Yes') : __('No');
    return String(value);
};

const viewing = ref(null);
const diffRows = computed(() => {
    const log = viewing.value;
    if (!log) return [];
    return fields(log).map((field) => ({
        field,
        before: show(log.old_values?.[field]),
        after: show(log.new_values?.[field]),
    }));
});
</script>
