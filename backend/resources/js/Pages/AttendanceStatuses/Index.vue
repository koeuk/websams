<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Attendance Statuses') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Choose the statuses teachers can record and how each one counts toward the attendance rate') }}</p>
                </div>
                <Button @click="openCreate" class="flex items-center gap-2">
                    <Plus class="w-4 h-4" />
                    {{ __('Create Status') }}
                </Button>
            </div>

            <Card class="overflow-hidden">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ __('Status') }}</TableHead>
                            <TableHead>{{ __('Code') }}</TableHead>
                            <TableHead>{{ __('Counts As') }}</TableHead>
                            <TableHead>{{ __('In Rate Total') }}</TableHead>
                            <TableHead>{{ __('Records') }}</TableHead>
                            <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="s in statuses" :key="s.id" :class="!s.is_active ? 'opacity-50' : ''">
                            <TableCell>
                                <span class="inline-flex items-center gap-2 rounded-full px-2.5 py-0.5 text-[12px] font-semibold" :class="badgeClass(s.color)">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>{{ s.name }}
                                </span>
                                <span v-if="s.is_system" class="ml-2 text-[11px] text-slate-400">{{ __('Core') }}</span>
                                <span v-if="!s.is_active" class="ml-2 text-[11px] text-slate-400">{{ __('Inactive') }}</span>
                            </TableCell>
                            <TableCell class="font-mono text-[13px] text-slate-500">{{ s.code }}</TableCell>
                            <TableCell>{{ weightLabel(s.weight) }}</TableCell>
                            <TableCell>{{ s.counts_in_total ? __('Yes') : __('No (ignored)') }}</TableCell>
                            <TableCell class="font-mono text-[13px]">{{ s.records }}</TableCell>
                            <TableCell class="text-right">
                                <RowActions :remove="!s.is_system" @edit="openEdit(s)" @delete="deleting = s" />
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-3 text-[12px] text-slate-500">
                    {{ __('Rate = (sum of "counts as" for each record) ÷ (records counted in the total) × 100.') }}
                </div>
            </Card>

            <ModalForm v-model:open="showForm" :title="editing ? __('Edit Status') : __('Create Status')">
                <div class="space-y-4">
                    <TranslatableInput v-model="form.name" :label="__('Name')" required :placeholder="{ en: 'e.g. Early leave', km: '', zh: '' }" />
                    <p v-if="form.errors['name.en']" class="text-[12px] text-rose-500 -mt-2">{{ form.errors['name.en'] }}</p>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Code') }}</Label>
                            <Input v-model="form.code" :disabled="editing?.is_system" placeholder="early_leave" class="font-mono" />
                            <p v-if="form.errors.code" class="text-[12px] text-rose-500 mt-1">{{ form.errors.code }}</p>
                            <p v-else class="text-[11px] text-slate-400 mt-1">{{ __('Lowercase letters, numbers and _') }}</p>
                        </div>
                        <div>
                            <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Order') }}</Label>
                            <Input v-model.number="form.sort_order" type="number" min="0" />
                        </div>
                    </div>
                    <div>
                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Colour') }}</Label>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="c in colors" :key="c" type="button"
                                class="rounded-full px-3 py-1 text-[12px] font-semibold ring-2 transition cursor-pointer"
                                :class="[badgeClass(c), form.color === c ? 'ring-slate-900' : 'ring-transparent']"
                                @click="form.color = c"
                            >{{ c }}</button>
                        </div>
                    </div>
                    <div>
                        <Label class="block text-[13px] font-medium text-slate-600 mb-1.5">{{ __('Counts as present') }}</Label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                v-for="w in weights" :key="w.value" type="button"
                                class="h-9 rounded-lg border text-[13px] font-medium transition-colors cursor-pointer"
                                :class="Number(form.weight) === w.value ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                                @click="form.weight = w.value"
                            >{{ w.label }}</button>
                        </div>
                    </div>
                    <label class="flex items-start gap-2.5 text-[13px] text-slate-700 cursor-pointer select-none">
                        <input v-model="form.counts_in_total" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 accent-slate-900" />
                        <span>{{ __('Count in the rate total') }}<span class="block text-[12px] text-slate-400">{{ __('Turn off for statuses that should not affect the rate, like "Excused".') }}</span></span>
                    </label>
                    <label v-if="!editing?.is_system" class="flex items-center gap-2.5 text-[13px] text-slate-700 cursor-pointer select-none">
                        <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-slate-900" />
                        {{ __('Active (teachers can choose it)') }}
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
                :title="__('Delete Status')"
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

defineProps({ statuses: Array, colors: Array });

const badgeClass = (color) => ({
    emerald: 'bg-emerald-50 text-emerald-700', amber: 'bg-amber-50 text-amber-700', rose: 'bg-rose-50 text-rose-700',
    sky: 'bg-sky-50 text-sky-700', violet: 'bg-violet-50 text-violet-700', orange: 'bg-orange-50 text-orange-700',
    teal: 'bg-teal-50 text-teal-700', slate: 'bg-slate-100 text-slate-600',
}[color] || 'bg-slate-100 text-slate-600');

const weights = [
    { value: 1, label: __('Present (100%)') },
    { value: 0.5, label: __('Half (50%)') },
    { value: 0, label: __('Absent (0%)') },
];
const weightLabel = (w) => weights.find((x) => x.value === Number(w))?.label ?? `${Math.round(w * 100)}%`;

const empty = () => ({ code: '', name: { en: '', km: '', zh: '' }, color: 'slate', weight: 0, counts_in_total: true, is_active: true, sort_order: 10 });
const showForm = ref(false);
const editing = ref(null);
const form = useForm(empty());

const openCreate = () => {
    editing.value = null;
    Object.assign(form, empty());
    form.clearErrors();
    showForm.value = true;
};
const openEdit = (s) => {
    editing.value = s;
    form.clearErrors();
    Object.assign(form, {
        code: s.code, name: { en: '', km: '', zh: '', ...(s.name_translations || {}) }, color: s.color,
        weight: Number(s.weight), counts_in_total: !!s.counts_in_total, is_active: !!s.is_active, sort_order: s.sort_order,
    });
    showForm.value = true;
};

const submit = () => {
    const opts = { preserveScroll: true, onSuccess: () => { showForm.value = false; } };
    editing.value
        ? form.put(route('admin.attendance-statuses.update', editing.value.id), opts)
        : form.post(route('admin.attendance-statuses.store'), opts);
};

const deleting = ref(null);
const removing = ref(false);
const destroy = () => {
    removing.value = true;
    router.delete(route('admin.attendance-statuses.destroy', deleting.value.id), {
        preserveScroll: true,
        onFinish: () => { removing.value = false; deleting.value = null; },
    });
};
</script>
