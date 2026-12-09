<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Academic Years') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Each class and semester belongs to an academic year') }}</p>
                </div>
                <Button @click="openCreate" class="flex items-center gap-2">
                    <Plus class="w-4 h-4" />
                    {{ __('Create Academic Year') }}
                </Button>
            </div>

            <Card class="overflow-hidden">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ __('Name') }}</TableHead>
                            <TableHead>{{ __('Start Date') }}</TableHead>
                            <TableHead>{{ __('End Date') }}</TableHead>
                            <TableHead>{{ __('Semesters') }}</TableHead>
                            <TableHead>{{ __('Classes') }}</TableHead>
                            <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="academicYear in academicYears.data" :key="academicYear.id">
                            <TableCell class="font-semibold text-slate-900">
                                {{ academicYear.name }}
                                <Badge v-if="academicYear.is_current" class="ml-2 border-0 bg-emerald-50 text-emerald-700">{{ __('Current') }}</Badge>
                            </TableCell>
                            <TableCell>{{ formatDate(academicYear.start_date) }}</TableCell>
                            <TableCell>{{ formatDate(academicYear.end_date) }}</TableCell>
                            <TableCell class="font-mono text-[13px]">{{ academicYear.semesters_count }}</TableCell>
                            <TableCell class="font-mono text-[13px]">{{ academicYear.classes_count }}</TableCell>
                            <TableCell class="text-right">
                                <RowActions @edit="openEdit(academicYear)" @delete="deleting = academicYear" />
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="!academicYears.data?.length">
                            <TableCell colspan="6" class="p-0">
                                <Empty class="border-0 rounded-none">
                                    <EmptyHeader>
                                        <EmptyMedia variant="icon"><CalendarRange class="w-6 h-6" /></EmptyMedia>
                                        <EmptyTitle>{{ __('No academic years') }}</EmptyTitle>
                                        <EmptyDescription>{{ __('Create one to start adding classes and semesters.') }}</EmptyDescription>
                                    </EmptyHeader>
                                </Empty>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <Pagination :pagination="academicYears" />
            </Card>

            <!-- Create / Edit -->
            <ModalForm v-model:open="showForm" :title="editing ? __('Edit Academic Year') : __('Create Academic Year')">
                <div class="space-y-4">
                    <div>
                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Name') }} <span class="text-rose-500">*</span></Label>
                        <Input v-model="form.name" :placeholder="__('e.g. 2026-2027')" @update:model-value="suggestDates" />
                        <p v-if="form.errors.name" class="text-[12px] text-rose-500 mt-1">{{ form.errors.name }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Start Date') }} <span class="text-rose-500">*</span></Label>
                            <DatePicker v-model="form.start_date" :placeholder="__('Pick start date')" />
                            <p v-if="form.errors.start_date" class="text-[12px] text-rose-500 mt-1">{{ form.errors.start_date }}</p>
                        </div>
                        <div>
                            <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('End Date') }} <span class="text-rose-500">*</span></Label>
                            <DatePicker v-model="form.end_date" :placeholder="__('Pick end date')" />
                            <p v-if="form.errors.end_date" class="text-[12px] text-rose-500 mt-1">{{ form.errors.end_date }}</p>
                        </div>
                    </div>
                    <label class="flex items-center gap-2.5 text-[13px] text-slate-700 cursor-pointer select-none">
                        <input v-model="form.is_current" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-slate-900" />
                        {{ __('Current academic year') }}
                    </label>
                </div>
                <template #footer>
                    <Button variant="outline" type="button" @click="showForm = false">{{ __('Cancel') }}</Button>
                    <Button type="button" :disabled="form.processing || !form.name || !form.start_date || !form.end_date" @click="submit">
                        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                        {{ editing ? __('Save Changes') : __('Create') }}
                    </Button>
                </template>
            </ModalForm>

            <!-- Delete -->
            <Modal
                :show="!!deleting"
                :title="__('Delete Academic Year')"
                :message="__(`Delete '{name}'?`, { name: deleting?.name })"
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
import { Plus, Loader2, CalendarRange } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import RowActions from '@/Components/RowActions.vue';
import ModalForm from '@/Components/ModalForm.vue';
import Modal from '@/Components/Modal.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Badge } from '@/Components/ui/badge';
import { Card } from '@/Components/ui/card';
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/Components/ui/table';
import { Empty, EmptyHeader, EmptyMedia, EmptyTitle, EmptyDescription } from '@/Components/ui/empty';
import { __ } from '@/Composables/useTranslate';

defineProps({ academicYears: Object });

const formatDate = (date) => date ? new Date(date).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) : '-';

const showForm = ref(false);
const editing = ref(null);
const form = useForm({ name: '', start_date: '', end_date: '', is_current: false });

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
};
const openEdit = (academicYear) => {
    editing.value = academicYear;
    form.clearErrors();
    form.name = academicYear.name;
    form.start_date = academicYear.start_date?.slice(0, 10) || '';
    form.end_date = academicYear.end_date?.slice(0, 10) || '';
    form.is_current = !!academicYear.is_current;
    showForm.value = true;
};

// Typing "2026-2027" pre-fills 1 Sep 2026 – 31 Aug 2027 when the dates are empty
const suggestDates = (value) => {
    const m = /^(\d{4})-(\d{4})$/.exec(value || '');
    if (!m || editing.value) return;
    if (!form.start_date) form.start_date = `${m[1]}-09-01`;
    if (!form.end_date) form.end_date = `${m[2]}-08-31`;
};

const submit = () => {
    const opts = { preserveScroll: true, onSuccess: () => { showForm.value = false; } };
    editing.value
        ? form.put(route('admin.academic-years.update', editing.value.id), opts)
        : form.post(route('admin.academic-years.store'), opts);
};

const deleting = ref(null);
const removing = ref(false);
const destroy = () => {
    removing.value = true;
    router.delete(route('admin.academic-years.destroy', deleting.value.id), {
        preserveScroll: true,
        onFinish: () => { removing.value = false; deleting.value = null; },
    });
};
</script>
