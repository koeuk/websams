<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('Attendance Records') }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ __('Track and manage student attendance') }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <Button variant="outline" as-child>
                        <a :href="exportUrl('csv')" class="flex items-center gap-2">
                            <Download class="w-4 h-4" />
                            {{ __('Export CSV') }}
                        </a>
                    </Button>
                    <Button variant="outline" as-child>
                        <a :href="exportUrl('pdf')" class="flex items-center gap-2">
                            <FileText class="w-4 h-4" />
                            {{ __('Export PDF') }}
                        </a>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link href="/admin/bulk-attendance" class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            {{ __('Bulk Mark') }}
                        </Link>
                    </Button>
                    <Button @click="openCreate" class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                        {{ __('Create Attendance') }}
                    </Button>
                </div>
            </div>


            <!-- Filters -->
            <Card class="overflow-hidden">
                <CardContent class="p-4 border-b border-slate-100 bg-slate-50/40">
                    <div class="flex flex-wrap gap-3 items-end">
                        <div class="flex-1 min-w-[220px]">
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Search') }}</label>
                            <Input v-model="search" type="text" :placeholder="__('Search student name, email or ID...')" @keyup.enter="applyFilters()" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Course') }}</label>
                            <FilterCombobox
                                v-model="courseFilter"
                                :options="courseOptions"
                                :placeholder="__('All Courses')"
                                @update:model-value="applyFilters(true)"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Class') }}</label>
                            <FilterCombobox
                                v-model="classFilter"
                                :options="classOptions"
                                :placeholder="__('All Classes')"
                                @update:model-value="applyFilters()"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Subject') }}</label>
                            <FilterCombobox
                                v-model="subjectFilter"
                                :options="subjectOptions"
                                :placeholder="__('All Subjects')"
                                @update:model-value="applyFilters()"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Status') }}</label>
                            <FilterCombobox
                                v-model="statusFilter"
                                :options="statusOptions"
                                :placeholder="__('All Status')"
                                @update:model-value="applyFilters()"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('From') }}</label>
                            <DatePicker v-model="dateFrom" :placeholder="__('Start date')" @update:model-value="applyFilters()" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('To') }}</label>
                            <DatePicker v-model="dateTo" :placeholder="__('End date')" @update:model-value="applyFilters()" />
                        </div>
                        <Button
                            v-if="search || courseFilter || classFilter || subjectFilter || statusFilter || dateFrom || dateTo"
                            variant="outline"
                            size="sm"
                            @click="clearFilters"
                            class="flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>
                            {{ __('Clear') }}
                        </Button>
                    </div>
                </CardContent>
            <!-- Table -->
                <div class="overflow-x-auto">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{{ __('Date') }}</TableHead>
                                <TableHead>{{ __('Time Slot') }}</TableHead>
                                <TableHead>{{ __('Student') }}</TableHead>
                                <TableHead>{{ __('Year') }}</TableHead>
                                <TableHead>{{ __('Class') }}</TableHead>
                                <TableHead>{{ __('Course') }}</TableHead>
                                <TableHead>{{ __('Subject') }}</TableHead>
                                <TableHead>{{ __('Status') }}</TableHead>
                                <TableHead>{{ __('Recorded By') }}</TableHead>
                                <TableHead class="text-right">{{ __('Actions') }}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="record in attendance.data" :key="record.id">
                                <TableCell class="whitespace-nowrap font-medium text-slate-900">{{ formatDate(record.date) }}</TableCell>
                                <TableCell class="whitespace-nowrap">{{ record.time_slot?.name || '-' }}</TableCell>
                                <TableCell class="font-semibold text-slate-900">{{ record.student?.name }}</TableCell>
                                <TableCell>{{ record.student?.year_level ? __('Year {n}', { n: record.student.year_level }) : '-' }}</TableCell>
                                <TableCell>{{ record.class_subject?.school_class?.name }}</TableCell>
                                <TableCell>{{ record.class_subject?.subject?.course?.name }}</TableCell>
                                <TableCell>{{ record.class_subject?.subject?.name }}</TableCell>
                                <TableCell>
                                    <Badge class="capitalize" :class="statusClass(record.status)">{{ record.status }}</Badge>
                                </TableCell>
                                <TableCell>{{ record.recorder?.name }}</TableCell>
                                <TableCell class="text-right">
                                    <RowActions :view-href="`/admin/attendance/${record.id}`" @edit="openEdit(record)" @delete="confirmDelete(record)" />
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="!attendance.data?.length">
                                <TableCell colspan="10" class="p-0">
                                    <Empty class="border-0 rounded-none">
                                        <EmptyHeader>
                                            <EmptyMedia variant="icon"><ClipboardList class="w-6 h-6" /></EmptyMedia>
                                            <EmptyTitle>{{ __('No attendance records') }}</EmptyTitle>
                                            <EmptyDescription>{{ __('Try adjusting your filters to find records.') }}</EmptyDescription>
                                        </EmptyHeader>
                                    </Empty>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
                <Pagination :pagination="attendance" />
            </Card>

            <!-- Create / Edit Form -->
            <AttendanceForm
                v-model:open="showForm"
                :record="editingRecord"
                :class-subjects="classSubjects"
                :students="students"
                :time-slots="timeSlots"
                :statuses="statuses"
            />

            <Modal :show="showDeleteModal" :title="__('Delete Attendance')" :message="__('Are you sure you want to delete this attendance record?')" :loading="deleting" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </AdminLayout>
</template>

<script setup>
import RowActions from '@/Components/RowActions.vue';
import { ref, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import Modal from '@/Components/Modal.vue';
import AttendanceForm from '@/Components/Forms/AttendanceForm.vue';
import FilterCombobox from '@/Components/FilterCombobox.vue';
import DatePicker from '@/Components/DatePicker.vue';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import { Card, CardContent } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/Components/ui/table';
import { Empty, EmptyHeader, EmptyMedia, EmptyTitle, EmptyDescription } from '@/Components/ui/empty';
import { ClipboardList, Download, FileText } from 'lucide-vue-next';
import { __ } from '@/Composables/useTranslate';

const props = defineProps({
    attendance: Object,
    courses: Array,
    classes: Array,
    subjects: Array,
    classSubjects: Array,
    students: Array,
    timeSlots: Array,
    statuses: Array,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const courseFilter = ref(props.filters?.course_id || '');
const classFilter = ref(props.filters?.class_id || '');
const subjectFilter = ref(props.filters?.subject_id || '');
const statusFilter = ref(props.filters?.status || '');

const courseOptions = computed(() => (props.courses || []).map(course => ({ value: course.id, label: course.name })));
const classOptions = computed(() => (props.classes || []).map(schoolClass => ({ value: schoolClass.id, label: schoolClass.name })));
const subjectOptions = computed(() => (props.subjects || []).map(subject => ({ value: subject.id, label: subject.name })));
const statusOptions = computed(() => props.statuses || []);
const dateFrom = ref(props.filters?.date_from || '');
const dateTo = ref(props.filters?.date_to || '');

const applyFilters = (resetSubject = false) => {
    if (resetSubject) subjectFilter.value = '';
    router.get('/admin/attendance', {
        filter: {
            search: search.value || undefined,
            course_id: courseFilter.value || undefined,
            class_id: classFilter.value || undefined,
            subject_id: subjectFilter.value || undefined,
            status: statusFilter.value || undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        },
    }, { preserveState: true });
};

// Export uses the filters currently selected on the page
const exportUrl = (format) => {
    const params = new URLSearchParams({ format });
    const current = {
        search: search.value,
        course_id: courseFilter.value, class_id: classFilter.value, subject_id: subjectFilter.value,
        status: statusFilter.value, date_from: dateFrom.value, date_to: dateTo.value,
    };
    Object.entries(current).forEach(([key, value]) => { if (value) params.append(`filter[${key}]`, value); });
    return `/admin/attendance/export?${params}`;
};

const clearFilters = () => {
    search.value = '';
    courseFilter.value = '';
    classFilter.value = '';
    subjectFilter.value = '';
    statusFilter.value = '';
    dateFrom.value = '';
    dateTo.value = '';
    router.get('/admin/attendance', {}, { preserveState: false });
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
};

const statusVariant = (status) => ({
    present: 'default',
    absent: 'destructive',
    late: 'secondary',
    excused: 'outline',
}[status] || 'outline');

const statusClass = (status) => ({
    'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-50': status === 'present',
    'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-50': status === 'absent',
    'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-50': status === 'late',
    'bg-sky-50 text-sky-700 border-sky-200 hover:bg-sky-50': status === 'excused',
});

// ── Create / Edit modal ───────────────────────────────────────────────────────
const showForm = ref(false);
const editingRecord = ref(null);
const openCreate = () => { editingRecord.value = null; showForm.value = true; };
const openEdit = (record) => { editingRecord.value = record; showForm.value = true; };

const showDeleteModal = ref(false);
const recordToDelete = ref(null);
const deleting = ref(false);
const confirmDelete = (record) => { recordToDelete.value = record; showDeleteModal.value = true; };
const deleteRecord = () => {
    deleting.value = true;
    router.delete(`/admin/attendance/${recordToDelete.value.id}`, {
        onFinish: () => { showDeleteModal.value = false; recordToDelete.value = null; deleting.value = false; },
    });
};
</script>
