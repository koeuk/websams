<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Schedule Changes') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Cancelled sessions and make-up classes') }}</p>
                </div>
                <Button @click="openCreate" class="flex items-center gap-2">
                    <Plus class="w-4 h-4" />
                    {{ __('Add Change') }}
                </Button>
            </div>

            <Card class="overflow-hidden">
                <CardContent class="p-4 border-b border-slate-100 bg-slate-50/40">
                    <div class="flex flex-wrap gap-2">
                        <Button v-for="tab in whenTabs" :key="tab.value" size="sm" :variant="when === tab.value ? 'default' : 'outline'" @click="setFilter('when', tab.value)">{{ tab.label }}</Button>
                        <span class="w-px bg-slate-200 mx-1"></span>
                        <Button v-for="tab in typeTabs" :key="tab.value || 'all'" size="sm" :variant="type === tab.value ? 'default' : 'outline'" @click="setFilter('type', tab.value)">{{ tab.label }}</Button>
                    </div>
                </CardContent>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ __('Date') }}</TableHead>
                            <TableHead>{{ __('Type') }}</TableHead>
                            <TableHead>{{ __('Class') }}</TableHead>
                            <TableHead>{{ __('Time Slot') }}</TableHead>
                            <TableHead>{{ __('Reason') }}</TableHead>
                            <TableHead>{{ __('Added By') }}</TableHead>
                            <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="change in changes.data" :key="change.id">
                            <TableCell class="whitespace-nowrap font-medium text-slate-900">{{ formatDate(change.date) }}</TableCell>
                            <TableCell>
                                <Badge class="border-0" :class="change.type === 'cancelled' ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'">
                                    {{ change.type === 'cancelled' ? __('Cancelled') : __('Make-up') }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-[13px]">
                                <div class="font-medium text-slate-900">{{ change.class_subject?.subject?.name }}</div>
                                <div class="text-[12px] text-slate-400">{{ change.class_subject?.school_class?.name }} · {{ change.class_subject?.teacher?.name || '-' }}</div>
                            </TableCell>
                            <TableCell class="text-[13px]">
                                {{ change.time_slot ? `${change.time_slot.name} (${change.time_slot.start_time?.slice(0, 5)}–${change.time_slot.end_time?.slice(0, 5)})` : __('All day') }}
                                <div v-if="change.room" class="text-[12px] text-slate-400">{{ change.room }}</div>
                            </TableCell>
                            <TableCell class="text-[13px] text-slate-600 max-w-[240px] truncate">{{ change.reason || '-' }}</TableCell>
                            <TableCell class="text-[13px]">{{ change.creator?.name || '-' }}</TableCell>
                            <TableCell class="text-right">
                                <RowActions :edit="false" @delete="deleting = change" />
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="!changes.data?.length">
                            <TableCell colspan="7" class="p-0">
                                <Empty class="border-0 rounded-none">
                                    <EmptyHeader>
                                        <EmptyMedia variant="icon"><CalendarX class="w-6 h-6" /></EmptyMedia>
                                        <EmptyTitle>{{ __('No schedule changes') }}</EmptyTitle>
                                        <EmptyDescription>{{ __('Cancel a session or add a make-up class when the timetable changes.') }}</EmptyDescription>
                                    </EmptyHeader>
                                </Empty>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <Pagination :pagination="changes" />
            </Card>

            <ModalForm v-model:open="showForm" :title="__('Add Schedule Change')">
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-2">
                        <button v-for="option in typeOptions" :key="option.value" type="button"
                            class="rounded-lg border px-3 py-2.5 text-left text-[13px] transition-colors"
                            :class="form.type === option.value ? 'border-slate-900 bg-slate-50' : 'border-slate-200 hover:border-slate-300'"
                            @click="form.type = option.value">
                            <span class="font-semibold text-slate-900 block">{{ option.label }}</span>
                            <span class="text-[12px] text-slate-500">{{ option.hint }}</span>
                        </button>
                    </div>
                    <div>
                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Class') }} <span class="text-rose-500">*</span></Label>
                        <FilterCombobox v-model="form.class_subject_id" :options="classSubjects" :placeholder="__('Select class')" class="w-full" />
                        <p v-if="form.errors.class_subject_id" class="text-[12px] text-rose-500 mt-1">{{ form.errors.class_subject_id }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Date') }} <span class="text-rose-500">*</span></Label>
                            <DatePicker v-model="form.date" :placeholder="__('Pick date')" />
                            <p v-if="form.errors.date" class="text-[12px] text-rose-500 mt-1">{{ form.errors.date }}</p>
                        </div>
                        <div>
                            <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Time Slot') }}<span v-if="form.type === 'makeup'" class="text-rose-500"> *</span></Label>
                            <select v-model="form.time_slot_id" class="w-full h-9 rounded-md border border-slate-200 bg-white px-3 text-sm">
                                <option value="">{{ form.type === 'cancelled' ? __('All sessions that day') : __('Select') }}</option>
                                <option v-for="slot in timeSlots" :key="slot.id" :value="slot.id">{{ slot.name }} ({{ slot.start_time?.slice(0, 5) }}–{{ slot.end_time?.slice(0, 5) }})</option>
                            </select>
                        </div>
                    </div>
                    <div v-if="form.type === 'makeup'">
                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Room') }}</Label>
                        <Input v-model="form.room" :placeholder="__('e.g. B-204')" />
                    </div>
                    <div>
                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Reason') }}</Label>
                        <Textarea v-model="form.reason" rows="3" :placeholder="form.type === 'cancelled' ? __('e.g. Teacher at a conference') : __('e.g. Replaces the class on 12 May')" />
                    </div>
                    <p class="text-[12px] text-slate-400">{{ __('Enrolled students are notified right away.') }}</p>
                </div>
                <template #footer>
                    <Button variant="outline" type="button" @click="showForm = false">{{ __('Cancel') }}</Button>
                    <Button type="button" :disabled="form.processing || !form.class_subject_id || !form.date || (form.type === 'makeup' && !form.time_slot_id)" @click="submit">
                        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                        {{ __('Save') }}
                    </Button>
                </template>
            </ModalForm>

            <Modal
                :show="!!deleting"
                :title="__('Remove Schedule Change')"
                :message="__('Remove this change? The regular timetable applies again.')"
                :loading="removing"
                @confirm="destroy"
                @cancel="deleting = null"
            />
        </div>
    </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { Plus, Loader2, CalendarX } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import RowActions from '@/Components/RowActions.vue';
import ModalForm from '@/Components/ModalForm.vue';
import Modal from '@/Components/Modal.vue';
import DatePicker from '@/Components/DatePicker.vue';
import FilterCombobox from '@/Components/FilterCombobox.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Textarea } from '@/Components/ui/textarea';
import { Badge } from '@/Components/ui/badge';
import { Card, CardContent } from '@/Components/ui/card';
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/Components/ui/table';
import { Empty, EmptyHeader, EmptyMedia, EmptyTitle, EmptyDescription } from '@/Components/ui/empty';
import { __ } from '@/Composables/useTranslate';

const props = defineProps({
    changes: Object,
    filters: { type: [Object, Array], default: () => ({}) },
    classSubjects: Array,
    timeSlots: Array,
});

const when = ref(props.filters.when || 'upcoming');
const type = ref(props.filters.type || '');
const whenTabs = [{ value: 'upcoming', label: __('Upcoming') }, { value: 'past', label: __('Past') }, { value: 'all', label: __('All') }];
const typeTabs = [{ value: '', label: __('All Types') }, { value: 'cancelled', label: __('Cancelled') }, { value: 'makeup', label: __('Make-up') }];
const typeOptions = [
    { value: 'cancelled', label: __('Cancel a session'), hint: __('No class, no attendance') },
    { value: 'makeup', label: __('Make-up class'), hint: __('An extra session') },
];

const setFilter = (key, value) => {
    if (key === 'when') when.value = value; else type.value = value;
    router.get('/admin/schedule-changes', { filter: { when: when.value, type: type.value || undefined } }, { preserveState: true, preserveScroll: true });
};

const formatDate = (date) => date ? new Date(date).toLocaleDateString(undefined, { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' }) : '-';

const showForm = ref(false);
const form = useForm({ type: 'cancelled', class_subject_id: '', date: '', time_slot_id: '', room: '', reason: '' });
const openCreate = () => {
    form.reset();
    form.clearErrors();
    showForm.value = true;
};
const submit = () => {
    form.post(route('admin.schedule-changes.store'), { preserveScroll: true, onSuccess: () => { showForm.value = false; } });
};

const deleting = ref(null);
const removing = ref(false);
const destroy = () => {
    removing.value = true;
    router.delete(route('admin.schedule-changes.destroy', deleting.value.id), {
        preserveScroll: true,
        onFinish: () => { removing.value = false; deleting.value = null; },
    });
};
</script>
