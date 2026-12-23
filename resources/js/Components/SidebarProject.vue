<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';
defineProps({ project: Object, href: String, linkClass: [String, Array], hideLock: Boolean });
</script>

<template>
    <Link :href :class="linkClass" :title="project.name">
        <Icon name="project" /><span class="truncate">{{ project.name }}</span>
        <template v-if="project.is_private && !hideLock"><Icon name="lock" class="size-3.5! opacity-50" /><span class="sr-only">{{ $t('Riêng tư') }}</span></template>
        <span v-if="project.open_tasks" class="text-muted-foreground ml-auto pl-1 text-xs font-normal tabular-nums" aria-hidden="true">{{ project.open_tasks }}</span>
    </Link>
</template>
