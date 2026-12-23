<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Icon from '../Components/Icon.vue';
import { ask } from '../lib';
import { tr } from '../i18n';

const props = defineProps({ items: Array, days: Number });
const base = computed(() => `/w/${usePage().props.workspace.slug}/trash`);
const TYPES = { task: ['tasks', tr('Việc')], document: ['document', tr('Tài liệu')], project: ['project', tr('Dự án')] };
const busy = ref(null);
const options = (i) => ({ preserveScroll: true, onStart: () => (busy.value = i), onFinish: () => (busy.value = null) });
const restore = (i) => router.post(`${base.value}/${i.type}/${i.id}`, {}, options(i));
const destroy = async (i) =>
    (await ask(tr('Xoá vĩnh viễn “:title”?', { title: i.title }), tr('Nội dung, bình luận và tệp bên trong mất hẳn. Không thể hoàn tác.'), tr('Xoá vĩnh viễn'))) && router.delete(`${base.value}/${i.type}/${i.id}`, options(i));
const cols = 'md:grid md:grid-cols-[1rem_minmax(0,1fr)_7rem_12rem_7rem_15rem]';
</script>

<template>
    <Head :title="$t('Thùng rác')" />
    <header class="page-header"><h1 class="text-base">{{ $t('Thùng rác') }}</h1></header>
    <div class="px-4 py-5 md:px-6">
        <p class="text-muted-foreground mb-4">{{ $t('Mọi thứ ở đây tự xoá hẳn sau :days ngày.', { days: props.days }) }}</p>
        <div v-if="items.length" class="list-head" :class="cols" aria-hidden="true"><span /><span>{{ $t('Tên') }}</span><span>{{ $t('Loại') }}</span><span>{{ $t('Dự án') }}</span><span>{{ $t('Xoá hẳn sau') }}</span><span /></div>
        <ul v-if="items.length">
            <li v-for="i in items" :key="i.type + i.id" class="list-row" :class="cols">
                <Icon :name="TYPES[i.type][0]" class="text-muted-foreground size-4 shrink-0" />
                <span class="min-w-0 max-md:flex-1"><span class="block truncate">{{ i.title }}</span><span class="text-muted-foreground block text-xs md:hidden">{{ [TYPES[i.type][1], i.project, $t('Còn :days ngày', { days: i.days })].filter(Boolean).join(', ') }}</span></span>
                <span class="text-muted-foreground max-md:hidden">{{ TYPES[i.type][1] }}</span>
                <span class="text-muted-foreground truncate max-md:hidden">{{ i.project }}</span>
                <span class="text-muted-foreground tabular-nums max-md:hidden">{{ $t(':days ngày', { days: i.days }) }}</span>
                <span class="flex justify-end gap-1 max-md:w-full">
                <button class="btn btn-outline btn-sm" :disabled="busy === i" :aria-label="$t('Khôi phục :title', { title: i.title })" @click="restore(i)">{{ $t('Khôi phục') }}</button>
                <button class="btn btn-danger btn-sm" :disabled="busy === i" :aria-label="$t('Xoá vĩnh viễn :title', { title: i.title })" @click="destroy(i)">{{ $t('Xoá vĩnh viễn') }}</button>
                </span>
            </li>
        </ul>
        <div v-else class="px-6 py-14 text-center"><h2>{{ $t('Thùng rác trống') }}</h2><p class="text-muted-foreground mt-1">{{ $t('Việc, tài liệu và dự án bạn xoá sẽ nằm ở đây để khôi phục khi cần.') }}</p></div>
    </div>
</template>
