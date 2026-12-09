<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Year Levels') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Levels students and classes can be placed in') }}</p>
                </div>
                <Button @click="openCreate" class="flex items-center gap-2">
                    <Plus class="w-4 h-4" />
                    {{ __('Create Year Level') }}
                </Button>
            </div>

            <Card class="overflow-hidden">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ __('Name') }}</TableHead>
                            <TableHead>{{ __('Level') }}</TableHead>
                            <TableHead>{{ __('Order') }}</TableHead>
                            <TableHead>{{ __('Students') }}</TableHead>
                            <TableHead>{{ __('Classes') }}</TableHead>
                            <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="yearLevel in yearLevels" :key="yearLevel.id" :class="!yearLevel.is_active ? 'opacity-50' : ''">
                            <TableCell class="font-semibold text-slate-900">
                                {{ yearLevel.name }}
                                <span v-if="!yearLevel.is_active" class="ml-2 text-[11px] font-normal text-slate-400">{{ __('Inactive') }}</span>
                            </TableCell>
                            <TableCell class="font-mono text-[13px] text-slate-500">{{ yearLevel.level }}</TableCell>
                            <TableCell class="font-mono text-[13px]">{{ yearLevel.sort_order }}</TableCell>
                            <TableCell class="font-mono text-[13px]">{{ yearLevel.students }}</TableCell>
                            <TableCell class="font-mono text-[13px]">{{ yearLevel.classes }}</TableCell>
                            <TableCell class="text-right">
                                <RowActions :remove="!yearLevel.students && !yearLevel.classes" @edit="openEdit(yearLevel)" @delete="deleting = yearLevel" />
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-3 text-[12px] text-slate-500">
                    {{ __('Year levels used by students or classes cannot be deleted; deactivate them to hide them from the forms.') }}
                </div>
            </Card>

            <ModalForm v-model:open="showForm" :title="editing ? __('Edit Year Level') : __('Create Year Level')">
                <div class="space-y-4">
                    <TranslatableInput v-model="form.name" :label="__('Name')" required :placeholder="{ en: 'e.g. Year 5', km: '', zh: '' }" />
                    <p v-if="form.errors['name.en']" class="text-[12px] text-rose-500 -mt-2">{{ form.errors['name.en'] }}</p>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Level') }}</Label>
                            <Input v-model.number="form.level" type="number" min="0" max="20" :disabled="editing && (editing.students > 0 || editing.classes > 0)" class="font-mono" />
                            <p v-if="form.errors.level" class="text-[12px] text-rose-500 mt-1">{{ form.errors.level }}</p>
                            <p v-else class="text-[11px] text-slate-400 mt-1">{{ __('Number stored on students and classes (0–20)') }}</p>
                        </div>
                        <div>
                            <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Order') }}</Label>
                            <Input v-model.number="form.sort_order" type="number" min="0" />
                        </div>
                    </div>
                    <label class="flex items-center gap-2.5 text-[13px] text-slate-700 cursor-pointer select-none">
                        <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-slate-900" />
                        {{ __('Active (shown in the user and class forms)') }}
                    </label>
                </div>
                <template #footer>
                    <Button variant="outline" type="button" @click="showForm = false">{{ __('Cancel') }}</Button>
                    <Button type="button" :disabled="form.processing || !form.name.en || form.level === '' || form.level === null" @click="submit">
                        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                        {{ editing ? __('Save Changes') : __('Create') }}
                    </Button>
                </template>
            </ModalForm>

            <Modal
                :show="!!deleting"
                :title="__('Delete Year Level')"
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
import { Plus, Loader2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import RowActions from '@/Components/RowActions.vue';
import ModalForm from '@/Components/ModalForm.vue';
import Modal from '@/Components/Modal.vue';
import TranslatableInput from '@/Components/Forms/TranslatableInput.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Card } from '@/Components/ui/card';
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/Components/ui/table';
import { __ } from '@/Composables/useTranslate';

defineProps({ yearLevels: Array });

const empty = () => ({ level: null, name: { en: '', km: '', zh: '' }, is_active: true, sort_order: 10 });
const showForm = ref(false);
const editing = ref(null);
const form = useForm(empty());

const openCreate = () => {
    editing.value = null;
    Object.assign(form, empty());
    form.clearErrors();
    showForm.value = true;
};
const openEdit = (yearLevel) => {
    editing.value = yearLevel;
    form.clearErrors();
    Object.assign(form, {
        level: yearLevel.level, name: { en: '', km: '', zh: '', ...(yearLevel.name_translations || {}) },
        is_active: !!yearLevel.is_active, sort_order: yearLevel.sort_order,
    });
    showForm.value = true;
};

const submit = () => {
    const options = { preserveScroll: true, onSuccess: () => { showForm.value = false; } };
    editing.value
        ? form.put(route('admin.year-levels.update', editing.value.id), options)
        : form.post(route('admin.year-levels.store'), options);
};

const deleting = ref(null);
const removing = ref(false);
const destroy = () => {
    removing.value = true;
    router.delete(route('admin.year-levels.destroy', deleting.value.id), {
        preserveScroll: true,
        onFinish: () => { removing.value = false; deleting.value = null; },
    });
};
</script>
