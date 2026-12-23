<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { Columns3, List } from '@lucide/vue';
import { computed } from 'vue';
import { view } from '../projectView';
import FolderIcon from './FolderIcon.vue';
import Icon from './Icon.vue';
import { tr } from '../i18n';

const props = defineProps({ project: Object, current: String });
const ws = computed(() => usePage().props.workspace);
const base = computed(() => `/w/${ws.value.slug}/p/${props.project.key}`);
const folder = computed(() => ws.value.folders.find((f) => f.id === ws.value.projects.find((p) => p.key === props.project.key)?.folder_id));
const views = [{ key: 'list', label: tr('Danh sách'), icon: List }, { key: 'board', label: tr('Bảng'), icon: Columns3 }];
const tab = (active) => ['relative flex h-9 shrink-0 items-center gap-1.5 text-[0.8125rem] font-medium -outline-offset-2 [&_svg]:size-4 pointer-coarse:h-11', active ? 'text-primary after:bg-primary after:absolute after:inset-x-0 after:bottom-0 after:h-0.5' : 'text-muted-foreground hover:text-foreground'];
</script>

<template>
    <header class="page-header h-auto flex-col items-stretch">
        <div class="flex h-12 items-center gap-2 lg:h-13">
            <template v-if="folder">
                <span class="text-muted-foreground flex min-w-0 items-center gap-1.5 max-sm:hidden"><FolderIcon :folder="folder" class="size-4.5 text-[0.625rem]" /><span class="max-w-48 truncate">{{ folder.name }}</span></span>
                <span class="text-muted-foreground/60 max-sm:hidden" aria-hidden="true">/</span>
            </template>
            <h1 class="min-w-0 truncate text-base">{{ project.name }}</h1>
            <span v-if="project.is_private" :title="$t('Riêng tư')" class="text-muted-foreground"><Icon name="lock" class="size-4" /><span class="sr-only">{{ $t('Riêng tư') }}</span></span>
            <span class="ml-2 flex"><slot /></span>
            <Link v-if="project.role === 'admin' || current === 'settings'" :href="`${base}/settings`" class="btn btn-ghost btn-sm btn-icon ml-auto" :class="current === 'settings' && 'text-primary!'" :aria-current="current === 'settings' ? 'page' : null" :aria-label="$t('Cài đặt dự án')" :title="$t('Cài đặt dự án')"><Icon name="settings" /></Link>
        </div>
        <nav :aria-label="$t('Dự án này')" class="flex gap-5">
            <component
                :is="current === 'tasks' ? 'button' : Link" v-for="v in views" :key="v.key" :href="current === 'tasks' ? null : base"
                :class="tab(current === 'tasks' && view === v.key)" :aria-current="current === 'tasks' && view === v.key ? 'page' : null" @click="view = v.key"
            ><component :is="v.icon" aria-hidden="true" />{{ v.label }}</component>
            <Link :href="`${base}/docs`" :class="tab(current === 'docs')" :aria-current="current === 'docs' ? 'page' : null"><Icon name="document" />{{ $t('Tài liệu', { count: 2 }) }}</Link>
        </nav>
    </header>
</template>
