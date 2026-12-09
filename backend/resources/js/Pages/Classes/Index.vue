<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Classes') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Manage classes and sections') }}</p>
                </div>
                <Button @click="openCreate" class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    {{ __('Create Class') }}
                </Button>
            </div>


            <Card class="overflow-hidden">
                <CardContent class="p-4 border-b border-slate-100 bg-slate-50/40">
                    <div class="flex flex-wrap gap-3 items-end">
                        <div class="flex-1 min-w-[200px]">
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Search') }}</label>
                            <Input v-model="search" type="text" :placeholder="__('Search classes...')" @keyup.enter="applyFilters" />
                        </div>
                        <Button v-if="search" variant="outline" @click="clearFilters" class="flex items-center gap-1.5 text-[12px]">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>
                            {{ __('Clear') }}
                        </Button>
                    </div>
                </CardContent>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{ __('Name') }}</TableHead>
                            <TableHead>{{ __('Section') }}</TableHead>
                            <TableHead>{{ __('Course') }}</TableHead>
                            <TableHead>{{ __('Academic Year') }}</TableHead>
                            <TableHead>{{ __('Subjects') }}</TableHead>
                            <TableHead>{{ __('Students') }}</TableHead>
                            <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="schoolClass in classes.data" :key="schoolClass.id">
                            <TableCell class="font-semibold text-slate-900">
                                <Link :href="`/admin/classes/${schoolClass.id}`" class="hover:text-beltei transition-colors">{{ schoolClass.name }}</Link>
                            </TableCell>
                            <TableCell>{{ schoolClass.section || '-' }}</TableCell>
                            <TableCell>{{ schoolClass.course?.name || '-' }}</TableCell>
                            <TableCell>
                                <Badge variant="secondary">{{ schoolClass.academic_year }}</Badge>
                            </TableCell>
                            <TableCell class="font-mono text-[13px]">{{ schoolClass.subjects_count }}</TableCell>
                            <TableCell class="font-mono text-[13px]" :class="schoolClass.capacity && schoolClass.students_count >= schoolClass.capacity ? 'text-rose-600' : ''">{{ schoolClass.students_count }}<span v-if="schoolClass.capacity" class="text-slate-400"> / {{ schoolClass.capacity }}</span></TableCell>
                            <TableCell class="text-right">
                                <RowActions :view-href="`/admin/classes/${schoolClass.id}`" @edit="openEdit(schoolClass)" @delete="router.visit(`/admin/classes/${schoolClass.id}/delete`, { preserveState: true, preserveScroll: true })" />
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="!classes.data?.length">
                            <TableCell colspan="7" class="p-0">
                                <Empty class="border-0 rounded-none">
                                    <EmptyHeader>
                                        <EmptyMedia variant="icon"><School class="w-6 h-6" /></EmptyMedia>
                                        <EmptyTitle>{{ __('No classes found') }}</EmptyTitle>
                                        <EmptyDescription>{{ __('Try adjusting your search or create a new class.') }}</EmptyDescription>
                                    </EmptyHeader>
                                </Empty>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <Pagination :pagination="classes" />
            </Card>

            <ClassForm v-model:open="showForm" :school-class="editingClass" :options="options" />
        </div>
    </AdminLayout>
</template>

<script setup>
import RowActions from '@/Components/RowActions.vue';
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import ClassForm from '@/Components/Forms/ClassForm.vue';
import { Input } from '@/Components/ui/input';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/Components/ui/table';
import { Card, CardContent } from '@/Components/ui/card';
import { Empty, EmptyHeader, EmptyMedia, EmptyTitle, EmptyDescription } from '@/Components/ui/empty';
import { School } from 'lucide-vue-next';
import { __ } from '@/Composables/useTranslate';

const props = defineProps({ classes: Object, filters: Object, options: Object });
const search = ref(props.filters?.search || '');

const applyFilters = () => {
    router.get('/admin/classes', { filter: { search: search.value || undefined } }, { preserveState: true });
};

const clearFilters = () => {
    search.value = '';
    router.get('/admin/classes', {}, { preserveState: false });
};

// ── Form (create & edit) ─────────────────────────────────
const showForm = ref(false);
const editingClass = ref(null);

const openCreate = () => { editingClass.value = null; showForm.value = true; };
const openEdit = (schoolClass) => { editingClass.value = schoolClass; showForm.value = true; };

</script>
