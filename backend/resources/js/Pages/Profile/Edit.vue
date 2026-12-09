<template>
    <AdminLayout>
        <div class="animate-fade-in">
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-slate-900 tracking-tight">{{ __('My Profile') }}</h2>
                <p class="text-sm text-slate-500 mt-1">{{ __('Manage your personal information and password') }}</p>
            </div>


            <div class="max-w-xl space-y-6">
                <ProfileForm :user="user" />
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ProfileForm from '@/Components/Forms/ProfileForm.vue';
import { __ } from '@/Composables/useTranslate';

defineProps({ user: Object });
</script>
