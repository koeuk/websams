<template>
    <AdminLayout>
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-900">{{ __('Semesters') }}</h2>
            <Button @click="openCreate" class="flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                {{ __('Create Semester') }}
            </Button>
        </div>


        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 bg-slate-50/40">
                <div class="flex flex-wrap gap-3 items-end">
                    <div class="flex-1 min-w-[220px]">
                        <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Search') }}</label>
                        <Input v-model="search" type="text" :placeholder="__('Search semesters...')" @keyup.enter="applyFilters()" />
                    </div>
                    <Button v-if="search" variant="outline" size="sm" @click="clearFilters" class="flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>
                        {{ __('Clear') }}
                    </Button>
                </div>
            </div>
            <Table>
                <TableHeader>
                    <TableRow class="bg-gray-50">
                        <TableHead>{{ __('Name') }}</TableHead>
                        <TableHead>{{ __('Academic Year') }}</TableHead>
                        <TableHead>{{ __('Start Date') }}</TableHead>
                        <TableHead>{{ __('End Date') }}</TableHead>
                        <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="semester in semesters.data" :key="semester.id">
                        <TableCell class="font-medium text-gray-900">{{ semester.name }}</TableCell>
                        <TableCell class="text-gray-600">{{ semester.academic_year }}</TableCell>
                        <TableCell class="text-gray-600">{{ formatDate(semester.start_date) }}</TableCell>
                        <TableCell class="text-gray-600">{{ formatDate(semester.end_date) }}</TableCell>
                        <TableCell class="text-right">
                            <RowActions @edit="openEdit(semester)" @delete="router.visit(`/admin/semesters/${semester.id}/delete`, { preserveState: true, preserveScroll: true })" />
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!semesters.data?.length">
                        <TableCell colspan="5" class="p-0">
                            <Empty class="border-0 rounded-none">
                                <EmptyHeader>
                                    <EmptyMedia variant="icon"><CalendarDays class="w-6 h-6" /></EmptyMedia>
                                    <EmptyTitle>{{ __('No semesters found') }}</EmptyTitle>
                                    <EmptyDescription>{{ __('Create a semester to get started.') }}</EmptyDescription>
                                </EmptyHeader>
                            </Empty>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
            <Pagination :pagination="semesters" />
        </div>

        <!-- Create / Edit Form -->
        <SemesterForm v-model:open="showForm" :semester="editingSemester" />
    </AdminLayout>
</template>

<script setup>
import RowActions from '@/Components/RowActions.vue';
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SemesterForm from '@/Components/Forms/SemesterForm.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/Components/ui/table';
import { Empty, EmptyHeader, EmptyMedia, EmptyTitle, EmptyDescription } from '@/Components/ui/empty';
import { CalendarDays } from 'lucide-vue-next';
import { __ } from '@/Composables/useTranslate';

const props = defineProps({ semesters: Object, filters: Object });

const search = ref(props.filters?.search || '');
const applyFilters = () => router.get('/admin/semesters', { filter: { search: search.value || undefined } }, { preserveState: true });
const clearFilters = () => {
    search.value = '';
    router.get('/admin/semesters', {}, { preserveState: false });
};

// ── Create / Edit ─────────────────────────────────────────────────────────────
const showForm = ref(false);
const editingSemester = ref(null);
const openCreate = () => { editingSemester.value = null; showForm.value = true; };
const openEdit = (semester) => { editingSemester.value = semester; showForm.value = true; };

const formatDate = (date) => date ? new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) : '-';
</script>
