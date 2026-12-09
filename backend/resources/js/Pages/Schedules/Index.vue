<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Schedules') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Weekly class schedules overview') }}</p>
                </div>
                <Button @click="openCreate" class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    {{ __('Create Schedule') }}
                </Button>
            </div>


            <Card class="overflow-hidden mb-6">
                <CardContent class="p-4 border-b border-slate-100 bg-slate-50/40">
                    <div class="flex flex-wrap gap-3 items-end">
                        <div class="flex-1 min-w-[220px]">
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Search') }}</label>
                            <Input v-model="search" type="text" :placeholder="__('Search class, subject, teacher or room...')" />
                        </div>
                        <Button v-if="search" variant="outline" size="sm" @click="search = ''" class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>
                            {{ __('Clear') }}
                        </Button>
                    </div>

                    <!-- Day tabs -->
                    <div role="tablist" :aria-label="__('Filter by day')" class="mt-4 flex flex-wrap gap-1.5">
                        <button
                            v-for="tab in dayTabs"
                            :key="tab.key"
                            type="button"
                            role="tab"
                            :aria-selected="activeDay === tab.key"
                            @click="setDay(tab.key)"
                            class="inline-flex items-center gap-2 h-9 px-3.5 rounded-lg text-[13px] font-medium transition-colors cursor-pointer border"
                            :class="activeDay === tab.key
                                ? 'bg-slate-900 text-white border-slate-900'
                                : tab.count
                                    ? 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 hover:text-slate-900'
                                    : 'bg-white text-slate-400 border-slate-100 hover:bg-slate-50'"
                        >
                            {{ tab.label }}
                            <span
                                class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[11px] font-semibold tabular-nums"
                                :class="activeDay === tab.key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'"
                            >{{ tab.count }}</span>
                        </button>
                    </div>
                </CardContent>
            </Card>

            <div class="space-y-6 stagger-children">
                <div v-for="(daySchedules, day) in visibleSchedules" :key="day" class="animate-fade-in-up">
                    <div class="flex items-center gap-3 mb-3">
                        <Badge :class="dayColors[day] || 'bg-slate-100 text-slate-600'" class="border-0">{{ dayLabels[day] || day }}</Badge>
                        <div class="flex-1 h-px bg-slate-100"></div>
                    </div>
                    <Card class="overflow-hidden">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{{ __('Time') }}</TableHead>
                                    <TableHead>{{ __('Class') }}</TableHead>
                                    <TableHead>{{ __('Subject') }}</TableHead>
                                    <TableHead>{{ __('Teacher') }}</TableHead>
                                    <TableHead>{{ __('Room') }}</TableHead>
                                    <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="schedule in daySchedules" :key="schedule.id">
                                    <TableCell class="font-medium text-slate-900 whitespace-nowrap">{{ schedule.time_slot?.name }} ({{ schedule.time_slot?.start_time?.slice(0,5) }} - {{ schedule.time_slot?.end_time?.slice(0,5) }})</TableCell>
                                    <TableCell>{{ schedule.class_subject?.school_class?.name }}</TableCell>
                                    <TableCell>{{ schedule.class_subject?.subject?.name }}</TableCell>
                                    <TableCell>{{ schedule.class_subject?.teacher?.name }}</TableCell>
                                    <TableCell>{{ schedule.room || '-' }}</TableCell>
                                    <TableCell class="text-right">
                                        <RowActions @edit="openEdit(schedule)" @delete="router.visit(`/admin/schedules/${schedule.id}/delete`, { preserveState: true, preserveScroll: true })" />
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </Card>
                </div>
            </div>

            <Card v-if="!Object.keys(visibleSchedules).length" class="overflow-hidden">
                <Empty class="border-0 rounded-none">
                    <EmptyHeader>
                        <EmptyMedia variant="icon"><CalendarDays class="w-6 h-6" /></EmptyMedia>
                        <EmptyTitle>{{ __('No schedules yet') }}</EmptyTitle>
                        <EmptyDescription>{{ __('Create your first schedule to get started.') }}</EmptyDescription>
                    </EmptyHeader>
                </Empty>
            </Card>

            <ScheduleForm v-model:open="showForm" :schedule="editingSchedule" :class-subjects="classSubjects" :time-slots="timeSlots" :days="props.days" />
        </div>
    </AdminLayout>
</template>

<script setup>
import RowActions from '@/Components/RowActions.vue';
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ScheduleForm from '@/Components/Forms/ScheduleForm.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Badge } from '@/Components/ui/badge';
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/Components/ui/table';
import { Card, CardContent } from '@/Components/ui/card';
import { Empty, EmptyHeader, EmptyMedia, EmptyTitle, EmptyDescription } from '@/Components/ui/empty';
import { CalendarDays } from 'lucide-vue-next';
import { __ } from '@/Composables/useTranslate';

const props = defineProps({ schedules: Object, classSubjects: Array, timeSlots: Array, days: Array });

// Live search across every loaded schedule; days with no matches are hidden
const search = ref('');
const filteredSchedules = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.schedules || {};
    const out = {};
    for (const [day, items] of Object.entries(props.schedules || {})) {
        const hits = items.filter(schedule => [
            schedule.class_subject?.school_class?.name, schedule.class_subject?.subject?.name, schedule.class_subject?.subject?.code,
            schedule.class_subject?.teacher?.name, schedule.time_slot?.name, schedule.room,
        ].some(value => String(value ?? '').toLowerCase().includes(q)));
        if (hits.length) out[day] = hits;
    }
    return out;
});

// Day tabs: "All" + Mon–Sun with counts (after search); kept in ?day=
const dayOrder = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
const initialDay = () => {
    if (typeof window === 'undefined') return 'all';
    const d = new URLSearchParams(window.location.search).get('day');
    return dayOrder.includes(d) ? d : 'all';
};
const activeDay = ref(initialDay());
const setDay = (key) => {
    activeDay.value = key;
    const url = new URL(window.location.href);
    if (key === 'all') url.searchParams.delete('day'); else url.searchParams.set('day', key);
    window.history.replaceState(window.history.state, '', url);
};
const dayTabs = computed(() => {
    const counts = Object.fromEntries(Object.entries(filteredSchedules.value).map(([day, items]) => [day, items.length]));
    const total = Object.values(counts).reduce((sum, count) => sum + count, 0);
    return [
        { key: 'all', label: __('All'), count: total },
        ...dayOrder.map((day) => ({ key: day, label: dayLabels[day], count: counts[day] || 0 })),
    ];
});
const visibleSchedules = computed(() => {
    if (activeDay.value === 'all') return filteredSchedules.value;
    const items = filteredSchedules.value[activeDay.value];
    return items ? { [activeDay.value]: items } : {};
});

const dayLabels = { mon: __('Monday'), tue: __('Tuesday'), wed: __('Wednesday'), thu: __('Thursday'), fri: __('Friday'), sat: __('Saturday'), sun: __('Sunday') };
const dayColors = { mon: 'bg-blue-50 text-blue-700', tue: 'bg-emerald-50 text-emerald-700', wed: 'bg-amber-50 text-amber-700', thu: 'bg-violet-50 text-violet-700', fri: 'bg-rose-50 text-rose-700', sat: 'bg-sky-50 text-sky-700', sun: 'bg-slate-100 text-slate-600' };

// ── Form (create & edit) ─────────────────────────────────
const showForm = ref(false);
const editingSchedule = ref(null);

const openCreate = () => { editingSchedule.value = null; showForm.value = true; };
const openEdit = (schedule) => { editingSchedule.value = schedule; showForm.value = true; };

</script>
