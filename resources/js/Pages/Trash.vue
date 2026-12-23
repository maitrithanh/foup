<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Icon from '../Components/Icon.vue';
import { ask } from '../lib';

const props = defineProps({ items: Array, days: Number });
const base = computed(() => `/w/${usePage().props.workspace.slug}/trash`);
const TYPES = { task: ['tasks', 'Việc'], document: ['document', 'Tài liệu'], project: ['project', 'Dự án'] };
const busy = ref(null);
const options = (i) => ({ preserveScroll: true, onStart: () => (busy.value = i), onFinish: () => (busy.value = null) });
const restore = (i) => router.post(`${base.value}/${i.type}/${i.id}`, {}, options(i));
const destroy = async (i) =>
    (await ask(`Xoá vĩnh viễn “${i.title}”?`, 'Nội dung, bình luận và tệp bên trong mất hẳn. Không thể hoàn tác.', 'Xoá vĩnh viễn')) && router.delete(`${base.value}/${i.type}/${i.id}`, options(i));
</script>

<template>
    <Head title="Thùng rác" />
    <header class="page-header"><h1 class="text-base">Thùng rác</h1></header>
    <div class="px-4 py-5 md:px-6">
        <p class="text-muted-foreground mb-4">Mọi thứ ở đây tự xoá hẳn sau {{ props.days }} ngày.</p>
        <ul v-if="items.length" class="card divide-y overflow-hidden">
            <li v-for="i in items" :key="i.type + i.id" class="flex min-h-14 flex-wrap items-center gap-x-3 gap-y-2 px-4 py-2.5">
                <Icon :name="TYPES[i.type][0]" class="text-muted-foreground size-5 shrink-0" />
                <span class="min-w-48 flex-1"><span class="block break-words">{{ i.title }}</span><span class="text-muted-foreground block text-xs">{{ TYPES[i.type][1] }}{{ i.project ? ` trong ${i.project}` : '' }}, còn {{ i.days }} ngày</span></span>
                <button class="btn btn-outline btn-sm" :disabled="busy === i" :aria-label="`Khôi phục ${i.title}`" @click="restore(i)">Khôi phục</button>
                <button class="btn btn-danger btn-sm" :disabled="busy === i" :aria-label="`Xoá vĩnh viễn ${i.title}`" @click="destroy(i)">Xoá vĩnh viễn</button>
            </li>
        </ul>
        <div v-else class="card px-6 py-14 text-center"><h2>Thùng rác trống</h2><p class="text-muted-foreground mt-1">Việc, tài liệu và dự án bạn xoá sẽ nằm ở đây để khôi phục khi cần.</p></div>
    </div>
</template>
