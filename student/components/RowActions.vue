<template>
  <DropdownMenuRoot :modal="false">
    <DropdownMenuTrigger
      class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 data-[state=open]:bg-slate-100 data-[state=open]:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#d4a017]/50"
      :aria-label="__('Actions')"
    >
      <MoreVertical class="h-4 w-4" aria-hidden="true" />
    </DropdownMenuTrigger>
    <DropdownMenuPortal>
      <DropdownMenuContent
        align="end"
        :side-offset="4"
        class="z-50 min-w-[170px] rounded-xl border border-slate-200 bg-white p-1 shadow-xl"
      >
        <template v-for="(item, i) in items" :key="item.label">
          <DropdownMenuSeparator v-if="item.danger && i > 0" class="my-1 h-px bg-slate-100" />
          <DropdownMenuItem
            class="flex w-full cursor-pointer select-none items-center gap-2.5 rounded-lg px-2.5 py-2 text-[13px] font-medium outline-none transition-colors"
            :class="item.danger
              ? 'text-rose-600 data-[highlighted]:bg-rose-50 data-[highlighted]:text-rose-700'
              : 'text-slate-700 data-[highlighted]:bg-slate-50 data-[highlighted]:text-slate-900'"
            :disabled="item.disabled"
            @select="item.onSelect()"
          >
            <component :is="item.icon" v-if="item.icon" class="h-4 w-4" :class="item.danger ? '' : (item.iconClass || 'text-slate-400')" aria-hidden="true" />
            {{ item.label }}
          </DropdownMenuItem>
        </template>
      </DropdownMenuContent>
    </DropdownMenuPortal>
  </DropdownMenuRoot>
</template>

<script setup lang="ts">
import type { Component } from 'vue'
import {
  DropdownMenuRoot, DropdownMenuTrigger, DropdownMenuPortal,
  DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator,
} from 'reka-ui'
import { MoreVertical } from 'lucide-vue-next'

export interface RowAction {
  label: string
  icon?: Component
  iconClass?: string
  danger?: boolean
  disabled?: boolean
  onSelect: () => void
}

defineProps<{ items: RowAction[] }>()
</script>
