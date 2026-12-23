<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import FolderIcon from './FolderIcon.vue';
import Icon from './Icon.vue';
import WorkspaceIcon from './WorkspaceIcon.vue';

/** Workspace / thư mục / dự án. Slot: mục cuối, ví dụ mã việc; có slot thì tên dự án thành liên kết. */
const props = defineProps({ project: Object });
const ws = computed(() => usePage().props.workspace);
const folder = computed(() => ws.value.folders.find((f) => f.id === ws.value.projects.find((p) => p.key === props.project.key)?.folder_id));
const link = 'hover:bg-accent hover:text-foreground -mx-1 flex min-w-0 items-center gap-1.5 rounded px-1 py-0.5';
</script>

<template>
    <nav :aria-label="$t('Đường dẫn')" class="text-muted-foreground flex min-w-0 items-center gap-2 text-[0.8125rem]">
        <Link :href="`/w/${ws.slug}`" :class="link" class="max-md:hidden" :title="ws.name"><WorkspaceIcon :workspace="ws" class="size-4.5!" /><span class="max-w-40 truncate">{{ ws.name }}</span></Link>
        <span class="opacity-50 max-md:hidden" aria-hidden="true">/</span>
        <template v-if="folder">
            <span class="flex min-w-0 items-center gap-1.5 max-sm:hidden" :title="folder.name"><FolderIcon :folder="folder" class="size-4.5 text-[0.625rem]" /><span class="max-w-40 truncate">{{ folder.name }}</span></span>
            <span class="opacity-50 max-sm:hidden" aria-hidden="true">/</span>
        </template>
        <component :is="$slots.default ? Link : 'h1'" :href="$slots.default ? `/w/${ws.slug}/p/${project.key}` : null" :class="$slots.default ? link : 'text-foreground flex min-w-0 items-center gap-1.5 text-[0.8125rem] font-semibold'" :title="project.name">
            <Icon name="project" class="size-4 shrink-0" /><span class="truncate">{{ project.name }}</span>
            <template v-if="project.is_private"><Icon name="lock" class="size-3.5 shrink-0 opacity-60" /><span class="sr-only">{{ $t('Riêng tư') }}</span></template>
        </component>
        <template v-if="$slots.default">
            <span class="opacity-50" aria-hidden="true">/</span>
            <span class="text-foreground shrink-0 font-semibold tabular-nums" aria-current="page"><slot /></span>
        </template>
    </nav>
</template>
