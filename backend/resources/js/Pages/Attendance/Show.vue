<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div class="flex items-center gap-4">
                    <Link href="/admin/attendance" class="flex items-center gap-1.5 text-sm text-slate-400 hover:text-slate-600 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M15 19l-7-7 7-7"/></svg>
                        {{ __('Back') }}
                    </Link>
                    <div class="h-5 w-px bg-slate-200"></div>
                    <div>
                        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Attendance Detail') }}</h2>
                        <p class="text-sm text-slate-500 mt-0.5">{{ record.student?.name }} - {{ formatDate(record.date) }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                <Button variant="outline" class="flex items-center gap-2" @click="toggleLock">
                    <component :is="record.is_locked ? LockOpen : Lock" class="w-4 h-4" />
                    {{ record.locked_at ? __('Unlock') : __('Lock') }}
                </Button>
                <Button as-child>
                    <Link :href="`/admin/attendance/${record.id}/edit`" class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        {{ __('Edit') }}
                    </Link>
                </Button>
                </div>
            </div>

            <div v-if="record.is_locked" class="mb-4 flex items-center gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[13px] text-amber-800">
                <Lock class="w-4 h-4 shrink-0" />
                {{ record.locked_at
                    ? __('Locked on {date}. Teachers cannot change it; admins can.', { date: formatDateTime(record.locked_at) })
                    : __('Locked automatically because it is older than the lock period in Settings. Admins can still edit it.') }}
            </div>

            <Card>
                <CardContent class="p-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-50">
                            <p class="text-[13px] text-slate-500">{{ __('Student') }}</p>
                            <p class="text-[13px] font-semibold text-slate-900">{{ record.student?.name }}</p>
                        </div>
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-50">
                            <p class="text-[13px] text-slate-500">{{ __('Date') }}</p>
                            <p class="text-[13px] font-semibold text-slate-900">{{ formatDate(record.date) }}</p>
                        </div>
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-50">
                            <p class="text-[13px] text-slate-500">{{ __('Time Slot') }}</p>
                            <p class="text-[13px] font-semibold text-slate-900">{{ record.time_slot?.name }} ({{ record.time_slot?.start_time?.slice(0,5) }} - {{ record.time_slot?.end_time?.slice(0,5) }})</p>
                        </div>
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-50">
                            <p class="text-[13px] text-slate-500">{{ __('Year Level') }}</p>
                            <p class="text-[13px] font-semibold text-slate-900">{{ record.student?.year_level ? __('Year {n}', { n: record.student.year_level }) : '-' }}</p>
                        </div>
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-50">
                            <p class="text-[13px] text-slate-500">{{ __('Class') }}</p>
                            <p class="text-[13px] font-semibold text-slate-900">{{ record.class_subject?.school_class?.name }}</p>
                        </div>
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-50">
                            <p class="text-[13px] text-slate-500">{{ __('Subject') }}</p>
                            <p class="text-[13px] font-semibold text-slate-900">{{ record.class_subject?.subject?.name }}</p>
                        </div>
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-50">
                            <p class="text-[13px] text-slate-500">{{ __('Course') }}</p>
                            <p class="text-[13px] font-semibold text-slate-900">{{ record.class_subject?.subject?.course?.name }}</p>
                        </div>
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-50">
                            <p class="text-[13px] text-slate-500">{{ __('Status') }}</p>
                            <Badge class="capitalize" :class="statusClass(record.status)">{{ record.status }}</Badge>
                        </div>
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-50">
                            <p class="text-[13px] text-slate-500">{{ __('Recorded By') }}</p>
                            <p class="text-[13px] font-semibold text-slate-900">{{ record.recorder?.name }}</p>
                        </div>
                        <div v-if="record.updater" class="flex items-center justify-between py-2.5 border-b border-slate-50">
                            <p class="text-[13px] text-slate-500">{{ __('Last Changed By') }}</p>
                            <p class="text-[13px] font-semibold text-slate-900">{{ record.updater.name }} · {{ formatDateTime(record.updated_at) }}</p>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <p class="text-[13px] text-slate-500">{{ __('Remarks') }}</p>
                            <p class="text-[13px] font-semibold text-slate-900">{{ stripHtml(record.remarks) || __('None') }}</p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- How the record was captured -->
            <Card class="mt-6">
                <CardContent class="p-6">
                    <h3 class="text-sm font-semibold text-slate-900 uppercase tracking-wider mb-4 flex items-center gap-2">
                        <div class="w-1.5 h-1.5 rounded-full bg-beltei-gold"></div>
                        {{ __('Check-in Details') }}
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8">
                        <div v-for="row in captureRows" :key="row.label" class="flex items-center justify-between py-2.5 border-b border-slate-50">
                            <p class="text-[13px] text-slate-500">{{ row.label }}</p>
                            <p class="text-[13px] font-semibold text-slate-900 text-right truncate max-w-[60%]" :title="row.value">
                                <a v-if="row.href" :href="row.href" target="_blank" rel="noopener" class="text-blue-600 hover:underline">{{ row.value }}</a>
                                <template v-else>{{ row.value }}</template>
                            </p>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AdminLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Lock, LockOpen } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import { Card, CardContent } from '@/Components/ui/card';
import { __ } from '@/Composables/useTranslate';
import { stripHtml } from '@/lib/utils';

const props = defineProps({ record: Object });

const toggleLock = () => router.post(`/admin/attendance/${props.record.id}/lock`, {}, { preserveScroll: true });

const formatDateTime = (value) => value
    ? new Date(value).toLocaleString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
    : '-';

const methodLabels = { manual: 'Teacher (manual)', qr: 'Student check-in (QR / code)', token: 'Student check-in (code)', bulk: 'Bulk entry', admin: 'Admin' };

const captureRows = computed(() => {
    const r = props.record;
    const rows = [
        { label: __('Method'), value: __(methodLabels[r.method] ?? r.method ?? '-') },
        { label: __('Check-in Time'), value: formatDateTime(r.check_in_at) },
        { label: __('Minutes Late'), value: r.minutes_late ?? '-' },
        { label: __('IP Address'), value: r.ip_address || '-' },
        { label: __('Device ID'), value: r.device_id || '-' },
        { label: __('Browser'), value: r.user_agent || '-' },
    ];
    if (r.latitude != null && r.longitude != null) {
        rows.push({
            label: __('Location'),
            value: `${Number(r.latitude).toFixed(5)}, ${Number(r.longitude).toFixed(5)}`,
            href: `https://www.google.com/maps?q=${r.latitude},${r.longitude}`,
        });
    }
    return rows;
});

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
};

const statusClass = (status) => ({
    'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-50': status === 'present',
    'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-50': status === 'absent',
    'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-50': status === 'late',
    'bg-sky-50 text-sky-700 border-sky-200 hover:bg-sky-50': status === 'excused',
});
</script>
