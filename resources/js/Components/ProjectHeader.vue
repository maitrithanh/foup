<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import { computed } from 'vue';
import Icon from './Icon.vue';
const props = defineProps({ project: Object, current: String });
const base = computed(() => `/w/${usePage().props.workspace.slug}/p/${props.project.key}`);
const tab = (name) => ['relative flex h-14 items-center gap-1.5 px-1 font-medium', props.current === name ? 'text-primary after:bg-primary after:absolute after:inset-x-0 after:-bottom-px after:h-0.5' : 'text-muted-foreground hover:text-foreground'];
</script>

<template>
    <header class="page-header h-auto min-h-14 flex-wrap gap-x-5 max-sm:top-2">
        <div class="flex min-w-0 items-center gap-3 max-sm:h-12 max-sm:w-full">
            <h1 class="min-w-0 truncate text-base">{{ project.name }}</h1>
            <span v-if="project.is_private" class="badge gap-1"><Lock class="size-3" aria-hidden="true" />Riêng tư</span>
            <slot />
        </div>
        <nav aria-label="Dự án này" class="flex gap-4 max-sm:-mt-2">
            <Link :href="base" :class="tab('tasks')" :aria-current="current === 'tasks' ? 'page' : null"><Icon name="tasks" class="size-4.5" />Việc</Link>
            <Link :href="`${base}/docs`" :class="tab('docs')" :aria-current="current === 'docs' ? 'page' : null"><Icon name="document" class="size-4.5" />Tài liệu</Link>
        </nav>
        <Link v-if="project.role === 'admin'" :href="`${base}/settings`" class="btn btn-ghost btn-sm btn-icon ml-auto" aria-label="Cài đặt dự án" title="Cài đặt dự án"><Icon name="settings" /></Link>
    </header>
</template>
