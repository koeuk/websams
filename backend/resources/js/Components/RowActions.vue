<template>
    <DropdownMenuRoot :modal="false">
        <DropdownMenuTrigger
            class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 data-[state=open]:bg-slate-100 data-[state=open]:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-beltei-gold/50 cursor-pointer"
            :aria-label="__('Actions')"
        >
            <MoreVertical class="h-4 w-4" />
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent
                align="end"
                :side-offset="4"
                class="z-50 min-w-[160px] rounded-xl border border-slate-200 bg-white p-1 shadow-xl data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95"
            >
                <DropdownMenuItem v-if="viewHref" as-child>
                    <Link :href="viewHref" :class="itemClass">
                        <Eye class="h-4 w-4 text-slate-400" />
                        {{ __('View') }}
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem v-if="edit" :class="itemClass" @select="$emit('edit')">
                    <Pencil class="h-4 w-4 text-blue-500" />
                    {{ __('Edit') }}
                </DropdownMenuItem>
                <slot />
                <template v-if="remove">
                    <DropdownMenuSeparator v-if="viewHref || edit || $slots.default" class="my-1 h-px bg-slate-100" />
                    <DropdownMenuItem
                        :class="[itemClass, 'text-rose-600 data-[highlighted]:bg-rose-50 data-[highlighted]:text-rose-700']"
                        @select="$emit('delete')"
                    >
                        <Trash2 class="h-4 w-4" />
                        {{ __('Delete') }}
                    </DropdownMenuItem>
                </template>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import {
    DropdownMenuRoot, DropdownMenuTrigger, DropdownMenuPortal,
    DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator,
} from 'reka-ui';
import { MoreVertical, Eye, Pencil, Trash2 } from 'lucide-vue-next';
import { __ } from '@/Composables/useTranslate';

defineProps({
    viewHref: { type: String, default: null },
    edit: { type: Boolean, default: true },
    remove: { type: Boolean, default: true },
});
defineEmits(['edit', 'delete']);

const itemClass = 'flex w-full cursor-pointer select-none items-center gap-2.5 rounded-lg px-2.5 py-2 text-[13px] font-medium text-slate-700 outline-none transition-colors data-[highlighted]:bg-slate-50 data-[highlighted]:text-slate-900';
</script>
