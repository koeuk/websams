<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Staff Roles') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Control which sections each admin can access.') }}</p>
                </div>
                <Button @click="openCreate"><Plus class="w-4 h-4" />{{ __('Create Role') }}</Button>
            </div>

            <div class="flex gap-3 rounded-xl border border-beltei-gold/25 bg-beltei-gold/5 p-4 mb-6">
                <ShieldCheck class="h-5 w-5 text-beltei-gold shrink-0 mt-0.5" />
                <p class="text-sm text-slate-600">{{ __('Admins without a staff role have full access. Assign a role in the user form to limit access. Only full-access admins can manage roles.') }}</p>
            </div>

            <Card class="overflow-hidden">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ __('Role') }}</TableHead>
                            <TableHead>{{ __('Permissions') }}</TableHead>
                            <TableHead>{{ __('Users') }}</TableHead>
                            <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="role in roles" :key="role.id">
                            <TableCell class="min-w-44 align-top py-4">
                                <p class="font-semibold text-slate-900">{{ role.name }}</p>
                                <p v-if="role.description" class="text-xs text-slate-500 mt-1 max-w-xs whitespace-normal">{{ role.description }}</p>
                            </TableCell>
                            <TableCell class="py-4">
                                <div class="flex flex-wrap gap-1.5 max-w-xl">
                                    <Badge v-for="permission in role.permissions" :key="permission" variant="secondary">{{ permissionLabel(permission) }}</Badge>
                                </div>
                            </TableCell>
                            <TableCell class="tabular-nums align-top py-4">{{ role.users_count }}</TableCell>
                            <TableCell class="text-right align-top py-4">
                                <RowActions @edit="openEdit(role)" @delete="deleting = role" />
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="!roles.length">
                            <TableCell :colspan="4" class="p-0">
                                <Empty class="border-0 rounded-none">
                                    <EmptyHeader>
                                        <EmptyMedia variant="icon"><ShieldCheck class="h-6 w-6" /></EmptyMedia>
                                        <EmptyTitle>{{ __('No staff roles yet') }}</EmptyTitle>
                                        <EmptyDescription>{{ __('Create a role for staff who need access to specific admin sections.') }}</EmptyDescription>
                                    </EmptyHeader>
                                </Empty>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </Card>

            <ModalForm v-model:open="showForm" :title="editing ? __('Edit Role') : __('Create Role')" :description="__('Dashboard and personal profile access are always included.')">
                <form id="staff-role-form" class="space-y-5" @submit.prevent="submit">
                    <div>
                        <Label for="role-name">{{ __('Name') }} <span class="text-rose-500">*</span></Label>
                        <Input id="role-name" v-model="form.name" class="mt-1.5" required maxlength="100" :aria-invalid="!!form.errors.name" />
                        <p v-if="form.errors.name" class="text-xs text-rose-500 mt-1">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <Label for="role-description">{{ __('Description') }}</Label>
                        <Input id="role-description" v-model="form.description" class="mt-1.5" maxlength="255" />
                        <p v-if="form.errors.description" class="text-xs text-rose-500 mt-1">{{ form.errors.description }}</p>
                    </div>
                    <fieldset>
                        <legend class="text-sm font-medium text-slate-900 mb-3">{{ __('Permissions') }} <span class="text-rose-500">*</span></legend>
                        <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 overflow-hidden">
                            <label v-for="permission in permissions" :key="permission" class="flex items-start gap-3 p-3.5 cursor-pointer hover:bg-slate-50 transition-colors">
                                <input v-model="form.permissions" :value="permission" type="checkbox" class="h-4 w-4 mt-0.5 shrink-0 rounded border-slate-300 accent-slate-900" />
                                <span>
                                    <span class="block text-sm font-medium text-slate-800">{{ permissionLabel(permission) }}</span>
                                    <span class="block text-xs text-slate-500 mt-0.5">{{ __(permissionDetails[permission]?.description || permission) }}</span>
                                </span>
                            </label>
                        </div>
                        <p v-if="permissionError" class="text-xs text-rose-500 mt-2">{{ permissionError }}</p>
                    </fieldset>
                </form>
                <template #footer>
                    <Button variant="outline" :disabled="form.processing" @click="showForm = false">{{ __('Cancel') }}</Button>
                    <Button type="submit" form="staff-role-form" :disabled="form.processing || !form.name.trim() || !form.permissions.length">
                        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                        {{ editing ? __('Save Changes') : __('Create Role') }}
                    </Button>
                </template>
            </ModalForm>

            <Modal :show="!!deleting" :title="__('Delete Role')" :message="__(`Delete '{name}'? Assigned users must be moved to another role first.`, { name: deleting?.name })" :loading="removing" @confirm="destroy" @cancel="deleting = null" />
        </div>
    </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { Loader2, Plus, ShieldCheck } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Modal from '@/Components/Modal.vue';
import ModalForm from '@/Components/ModalForm.vue';
import RowActions from '@/Components/RowActions.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/Components/ui/empty';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table';
import { __ } from '@/Composables/useTranslate';

defineProps({ roles: { type: Array, default: () => [] }, permissions: { type: Array, default: () => [] } });

const permissionDetails = {
    'users.manage': { label: 'Manage users', description: 'Create and update teachers and students, and import users.' },
    'academic.manage': { label: 'Manage academics', description: 'Manage courses, subjects, classes, enrollments, academic years, semesters and holidays.' },
    'scheduling.manage': { label: 'Manage scheduling', description: 'Manage time slots, schedules and schedule changes.' },
    'attendance.view': { label: 'View attendance', description: 'View attendance, track students, generate reports and export records.' },
    'attendance.manage': { label: 'Manage attendance', description: 'View, record and update attendance, manage statuses and mark bulk attendance.' },
    'notifications.view': { label: 'View notifications', description: 'Open the notifications inbox.' },
    'audit.view': { label: 'View audit log', description: 'Review recorded system activity.' },
    'settings.manage': { label: 'Manage settings', description: 'Update system settings, genders and year levels.' },
};
const permissionLabel = (permission) => __(permissionDetails[permission]?.label || permission);
const editing = ref(null);
const showForm = ref(false);
const form = useForm({ name: '', description: '', permissions: [] });
const permissionError = computed(() => Object.entries(form.errors).find(([key]) => key === 'permissions' || key.startsWith('permissions.'))?.[1]);

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
};
const openEdit = (role) => {
    editing.value = role;
    form.clearErrors();
    form.name = role.name;
    form.description = role.description || '';
    form.permissions = [...role.permissions];
    showForm.value = true;
};
const submit = () => {
    if (form.processing) return;
    const options = { preserveScroll: true, onSuccess: () => { showForm.value = false; } };
    editing.value
        ? form.put(route('admin.staff-roles.update', editing.value.id), options)
        : form.post(route('admin.staff-roles.store'), options);
};
const deleting = ref(null);
const removing = ref(false);
const destroy = () => {
    if (removing.value || !deleting.value) return;
    removing.value = true;
    router.delete(route('admin.staff-roles.destroy', deleting.value.id), {
        preserveScroll: true,
        onFinish: () => { removing.value = false; deleting.value = null; },
    });
};
</script>
