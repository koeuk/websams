<template>
  <div v-if="meta && meta.last_page > 1" class="flex items-center justify-between gap-3 px-4 py-3 border-t border-slate-100 text-[13px] text-slate-500">
    <span>{{ __('Showing {from}–{to} of {total}', { from: meta.from ?? 0, to: meta.to ?? 0, total: meta.total }) }}</span>
    <div class="flex items-center gap-2">
      <Button variant="outline" size="sm" :disabled="meta.current_page <= 1" @click="$emit('change', meta.current_page - 1)">{{ __('Previous') }}</Button>
      <span class="tabular-nums">{{ meta.current_page }} / {{ meta.last_page }}</span>
      <Button variant="outline" size="sm" :disabled="meta.current_page >= meta.last_page" @click="$emit('change', meta.current_page + 1)">{{ __('Next') }}</Button>
    </div>
  </div>
</template>

<script setup lang="ts">
// Previous/next pager for a Laravel paginated API response
defineProps<{ meta: { current_page: number; last_page: number; from: number | null; to: number | null; total: number } | null }>()
defineEmits<{ change: [page: number] }>()
</script>
