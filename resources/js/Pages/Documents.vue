<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ChevronLeft, Plus } from '@lucide/vue';
import { computed, defineAsyncComponent } from 'vue';
import Icon from '../Components/Icon.vue';
import ProjectHeader from '../Components/ProjectHeader.vue';
import { day } from '../lib';
const DocumentEditor = defineAsyncComponent(() => import('../Components/DocumentEditor.vue'));

const props = defineProps({ project: Object, documents: Array, document: Object });
const base = computed(() => `/w/${usePage().props.workspace.slug}/p/${props.project.key}/docs`);
const canEdit = computed(() => props.project.role !== 'viewer');
const create = () => router.post(base.value);
</script>

<template>
    <Head :title="document?.title ?? $t('Tài liệu :name', { name: project.name })" />
    <ProjectHeader :project current="docs" />
    <div class="md:grid md:min-h-[calc(100dvh-8.75rem-1px)] lg:min-h-[calc(100dvh-6.5rem-3px)] md:grid-cols-[16rem_minmax(0,1fr)]">
        <!-- Điện thoại: hiện danh sách hoặc tài liệu, không hiện cả hai. -->
        <aside class="p-3 md:border-r" :class="{ 'max-md:hidden': document }">
            <div class="mb-1 flex h-9 items-center justify-between pl-2.5">
                <h2>{{ $t('Tài liệu', { count: 2 }) }}</h2>
                <button v-if="canEdit" class="btn btn-ghost btn-sm btn-icon" :aria-label="$t('Tạo tài liệu')" :title="$t('Tạo tài liệu')" @click="create"><Plus /></button>
            </div>
            <ul class="grid grid-cols-1 gap-0.5">
                <li v-for="d in documents" :key="d.id">
                    <Link
                        :href="`${base}/${d.id}`" preserve-scroll :aria-current="d.id === document?.id ? 'page' : null"
                        class="flex min-h-9 items-center gap-2.5 rounded-lg px-2.5 py-1.5" :class="d.id === document?.id ? 'bg-primary/8 text-primary font-medium' : 'hover:bg-muted/60'"
                    ><Icon name="document" class="size-4.5 shrink-0" /><span class="min-w-0 flex-1 truncate">{{ d.title }}</span><span class="text-muted-foreground text-xs font-normal">{{ day(d.updated_at) }}</span></Link>
                </li>
            </ul>
        </aside>

        <div v-if="document" class="min-w-0">
            <Link :href="base" class="text-muted-foreground flex items-center gap-1 px-4 pt-4 md:hidden"><ChevronLeft class="size-4" />{{ $t('Mọi tài liệu') }}</Link>
            <DocumentEditor :key="document.id" :document :url="`${base}/${document.id}`" :can-edit="canEdit" />
        </div>
        <div v-else class="flex flex-col items-center justify-center px-6 py-16 text-center" :class="{ 'max-md:hidden': documents.length }">
            <Icon name="document" class="text-muted-foreground size-9" />
            <h2 class="mt-3">{{ documents.length ? $t('Chọn một tài liệu để đọc') : $t('Dự án chưa có tài liệu') }}</h2>
            <p class="text-muted-foreground mt-1 max-w-sm">{{ $t('Ghi lại quy trình, biên bản họp hay yêu cầu để cả nhóm cùng xem và sửa.') }}</p>
            <button v-if="canEdit" class="btn btn-primary mt-5" @click="create"><Plus />{{ $t('Tạo tài liệu') }}</button>
        </div>
    </div>
</template>
