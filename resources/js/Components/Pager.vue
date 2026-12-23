<script setup>
import { Link } from '@inertiajs/vue3';
defineProps({ page: Object, label: String });
</script>

<template>
    <nav v-if="page.last_page > 1" :aria-label="label" class="flex items-center justify-end gap-2 border-t p-3">
        <span class="text-muted-foreground mr-auto pl-2 tabular-nums">{{ $t('Trang :current_page/:last_page', { current_page: page.current_page, last_page: page.last_page }) }}</span>
        <Link v-if="page.prev_page_url" :href="page.prev_page_url" class="btn btn-outline btn-sm">{{ $t('Trang trước') }}</Link>
        <Link v-if="page.next_page_url" :href="page.next_page_url" class="btn btn-outline btn-sm">{{ $t('Trang sau') }}</Link>
    </nav>
</template>
