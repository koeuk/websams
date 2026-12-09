<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Time Slots') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Manage class time periods') }}</p>
                </div>
                <Button @click="openCreate" class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    {{ __('Create Time Slot') }}
                </Button>
            </div>


            <Card class="overflow-hidden">
                <div class="p-4 border-b border-slate-100 bg-slate-50/40">
                    <div class="flex flex-wrap gap-3 items-end">
                        <div class="flex-1 min-w-[220px]">
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Search') }}</label>
                            <Input v-model="search" type="text" :placeholder="__('Search time slots...')" @keyup.enter="applyFilters()" />
                        </div>
                        <Button v-if="search" variant="outline" size="sm" @click="clearFilters" class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>
                            {{ __('Clear') }}
                        </Button>
                    </div>
                </div>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ __('Name') }}</TableHead>
                            <TableHead>{{ __('Start') }}</TableHead>
                            <TableHead>{{ __('End') }}</TableHead>
                            <TableHead>{{ __('Type') }}</TableHead>
                            <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="ts in timeSlots.data" :key="ts.id">
                            <TableCell class="font-semibold text-slate-900">{{ ts.name }}</TableCell>
                            <TableCell class="font-mono text-[13px]">{{ ts.start_time?.slice(0,5) }}</TableCell>
                            <TableCell class="font-mono text-[13px]">{{ ts.end_time?.slice(0,5) }}</TableCell>
                            <TableCell>
                                <Badge variant="outline" :class="typeBadgeClass(ts.type)">{{ ts.type }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <RowActions @edit="openEdit(ts)" @delete="router.visit(`/admin/time-slots/${ts.id}/delete`, { preserveState: true, preserveScroll: true })" />
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="!timeSlots.data?.length">
                            <TableCell colspan="5" class="p-0">
                                <Empty class="border-0 rounded-none">
                                    <EmptyHeader>
                                        <EmptyMedia variant="icon"><Clock class="w-6 h-6" /></EmptyMedia>
                                        <EmptyTitle>{{ __('No time slots') }}</EmptyTitle>
                                        <EmptyDescription>{{ __('Create a time slot to define class periods.') }}</EmptyDescription>
                                    </EmptyHeader>
                                </Empty>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <Pagination :pagination="timeSlots" />
            </Card>

            <!-- Create / Edit Form -->
            <TimeSlotForm v-model:open="showForm" :time-slot="editingTimeSlot" :types="props.types" />
        </div>
    </AdminLayout>
</template>

<script setup>
import RowActions from '@/Components/RowActions.vue';
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import TimeSlotForm from '@/Components/Forms/TimeSlotForm.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Badge } from '@/Components/ui/badge';
import { Card } from '@/Components/ui/card';
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/Components/ui/table';
import { Empty, EmptyHeader, EmptyMedia, EmptyTitle, EmptyDescription } from '@/Components/ui/empty';
import { Clock } from 'lucide-vue-next';
import { __ } from '@/Composables/useTranslate';

const props = defineProps({ timeSlots: Object, types: Array, filters: Object });

const search = ref(props.filters?.search || '');
const applyFilters = () => router.get('/admin/time-slots', { filter: { search: search.value || undefined } }, { preserveState: true });
const clearFilters = () => {
    search.value = '';
    router.get('/admin/time-slots', {}, { preserveState: false });
};

// ── Create / Edit ─────────────────────────────────────────────────────────────
const showForm = ref(false);
const editingTimeSlot = ref(null);
const openCreate = () => { editingTimeSlot.value = null; showForm.value = true; };
const openEdit = (ts) => { editingTimeSlot.value = ts; showForm.value = true; };

const typeBadgeClass = (type) => ({
    'bg-sky-50 text-sky-700 ring-1 ring-sky-200': type === 'morning',
    'bg-amber-50 text-amber-700 ring-1 ring-amber-200': type === 'afternoon',
    'bg-violet-50 text-violet-700 ring-1 ring-violet-200': type === 'evening',
});
</script>
