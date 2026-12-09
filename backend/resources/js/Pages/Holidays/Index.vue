<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Holidays') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Attendance cannot be taken on these days') }}</p>
                </div>
                <Button @click="openCreate" class="flex items-center gap-2">
                    <Plus class="w-4 h-4" />
                    {{ __('Create Holiday') }}
                </Button>
            </div>

            <Card class="overflow-hidden">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ __('Name') }}</TableHead>
                            <TableHead>{{ __('Start Date') }}</TableHead>
                            <TableHead>{{ __('End Date') }}</TableHead>
                            <TableHead>{{ __('Type') }}</TableHead>
                            <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="holiday in holidays.data" :key="holiday.id">
                            <TableCell class="font-semibold text-slate-900">
                                {{ holiday.name }}
                            </TableCell>
                            <TableCell>{{ formatDate(holiday.start_date) }}</TableCell>
                            <TableCell>{{ formatDate(holiday.end_date) }}</TableCell>
                            <TableCell><Badge variant="outline" class="capitalize">{{ __(holiday.type) }}</Badge></TableCell>
                            <TableCell class="text-right">
                                <RowActions @edit="openEdit(holiday)" @delete="deleting = holiday" />
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="!holidays.data?.length">
                            <TableCell colspan="5" class="p-0">
                                <Empty class="border-0 rounded-none">
                                    <EmptyHeader>
                                        <EmptyMedia variant="icon"><CalendarRange class="w-6 h-6" /></EmptyMedia>
                                        <EmptyTitle>{{ __('No holidays') }}</EmptyTitle>
                                        <EmptyDescription>{{ __('Add public holidays, school breaks and exam days.') }}</EmptyDescription>
                                    </EmptyHeader>
                                </Empty>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <Pagination :pagination="holidays" />
            </Card>

            <!-- Create / Edit -->
            <ModalForm v-model:open="showForm" :title="editing ? __('Edit Holiday') : __('Create Holiday')">
                <div class="space-y-4">
                    <div>
                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Name') }} <span class="text-rose-500">*</span></Label>
                        <Input v-model="form.name" :placeholder="__('e.g. Khmer New Year')" />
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
                    <div>
                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Type') }}</Label>
                        <select v-model="form.type" class="w-full h-9 rounded-md border border-slate-200 bg-white px-3 text-sm capitalize">
                            <option v-for="type in types" :key="type" :value="type">{{ __(type) }}</option>
                        </select>
                    </div>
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
                :title="__('Delete Holiday')"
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

defineProps({ holidays: Object, types: Array });

const formatDate = (date) => date ? new Date(date).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) : '-';

const showForm = ref(false);
const editing = ref(null);
const form = useForm({ name: '', start_date: '', end_date: '', type: 'public' });

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
};
const openEdit = (holiday) => {
    editing.value = holiday;
    form.clearErrors();
    form.name = holiday.name;
    form.start_date = holiday.start_date?.slice(0, 10) || '';
    form.end_date = holiday.end_date?.slice(0, 10) || '';
    form.type = holiday.type;
    showForm.value = true;
};

const submit = () => {
    const opts = { preserveScroll: true, onSuccess: () => { showForm.value = false; } };
    editing.value
        ? form.put(route('admin.holidays.update', editing.value.id), opts)
        : form.post(route('admin.holidays.store'), opts);
};

const deleting = ref(null);
const removing = ref(false);
const destroy = () => {
    removing.value = true;
    router.delete(route('admin.holidays.destroy', deleting.value.id), {
        preserveScroll: true,
        onFinish: () => { removing.value = false; deleting.value = null; },
    });
};
</script>
