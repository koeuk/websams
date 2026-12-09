<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Genders') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Options shown in the gender field of user profiles') }}</p>
                </div>
                <Button @click="openCreate" class="flex items-center gap-2">
                    <Plus class="w-4 h-4" />
                    {{ __('Create Gender') }}
                </Button>
            </div>

            <Card class="overflow-hidden">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ __('Name') }}</TableHead>
                            <TableHead>{{ __('Code') }}</TableHead>
                            <TableHead>{{ __('Order') }}</TableHead>
                            <TableHead>{{ __('Users') }}</TableHead>
                            <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="gender in genders" :key="gender.id" :class="!gender.is_active ? 'opacity-50' : ''">
                            <TableCell class="font-semibold text-slate-900">
                                {{ gender.name }}
                                <span v-if="gender.is_system" class="ml-2 text-[11px] font-normal text-slate-400">{{ __('Built-in') }}</span>
                                <span v-if="!gender.is_active" class="ml-2 text-[11px] font-normal text-slate-400">{{ __('Inactive') }}</span>
                            </TableCell>
                            <TableCell class="font-mono text-[13px] text-slate-500">{{ gender.code }}</TableCell>
                            <TableCell class="font-mono text-[13px]">{{ gender.sort_order }}</TableCell>
                            <TableCell class="font-mono text-[13px]">{{ gender.users }}</TableCell>
                            <TableCell class="text-right">
                                <RowActions :remove="!gender.is_system && !gender.users" @edit="openEdit(gender)" @delete="deleting = gender" />
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-3 text-[12px] text-slate-500">
                    {{ __('Built-in genders and genders assigned to users cannot be deleted; deactivate them to hide them from the form.') }}
                </div>
            </Card>

            <ModalForm v-model:open="showForm" :title="editing ? __('Edit Gender') : __('Create Gender')">
                <div class="space-y-4">
                    <TranslatableInput v-model="form.name" :label="__('Name')" required :placeholder="{ en: 'e.g. Prefer not to say', km: '', zh: '' }" />
                    <p v-if="form.errors['name.en']" class="text-[12px] text-rose-500 -mt-2">{{ form.errors['name.en'] }}</p>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Code') }}</Label>
                            <Input v-model="form.code" :disabled="editing?.is_system || editing?.users > 0" placeholder="prefer_not_to_say" class="font-mono" />
                            <p v-if="form.errors.code" class="text-[12px] text-rose-500 mt-1">{{ form.errors.code }}</p>
                            <p v-else class="text-[11px] text-slate-400 mt-1">{{ __('Lowercase letters, numbers and _') }}</p>
                        </div>
                        <div>
                            <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Order') }}</Label>
                            <Input v-model.number="form.sort_order" type="number" min="0" />
                        </div>
                    </div>
                    <label class="flex items-center gap-2.5 text-[13px] text-slate-700 cursor-pointer select-none">
                        <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-slate-900" />
                        {{ __('Active (shown in the user form)') }}
                    </label>
                </div>
                <template #footer>
                    <Button variant="outline" type="button" @click="showForm = false">{{ __('Cancel') }}</Button>
                    <Button type="button" :disabled="form.processing || !form.name.en || !form.code" @click="submit">
                        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                        {{ editing ? __('Save Changes') : __('Create') }}
                    </Button>
                </template>
            </ModalForm>

            <Modal
                :show="!!deleting"
                :title="__('Delete Gender')"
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

defineProps({ genders: Array });

const empty = () => ({ code: '', name: { en: '', km: '', zh: '' }, is_active: true, sort_order: 10 });
const showForm = ref(false);
const editing = ref(null);
const form = useForm(empty());

const openCreate = () => {
    editing.value = null;
    Object.assign(form, empty());
    form.clearErrors();
    showForm.value = true;
};
const openEdit = (gender) => {
    editing.value = gender;
    form.clearErrors();
    Object.assign(form, {
        code: gender.code, name: { en: '', km: '', zh: '', ...(gender.name_translations || {}) },
        is_active: !!gender.is_active, sort_order: gender.sort_order,
    });
    showForm.value = true;
};

const submit = () => {
    const options = { preserveScroll: true, onSuccess: () => { showForm.value = false; } };
    editing.value
        ? form.put(route('admin.genders.update', editing.value.id), options)
        : form.post(route('admin.genders.store'), options);
};

const deleting = ref(null);
const removing = ref(false);
const destroy = () => {
    removing.value = true;
    router.delete(route('admin.genders.destroy', deleting.value.id), {
        preserveScroll: true,
        onFinish: () => { removing.value = false; deleting.value = null; },
    });
};
</script>
