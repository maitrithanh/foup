<script setup>
import { router } from '@inertiajs/vue3';
import { DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';
import { onUnmounted, ref, watch } from 'vue';
import { find, STATUSES } from '../lib';
import Icon from './Icon.vue';
import OptionIcon from './OptionIcon.vue';

const props = defineProps({ slug: String });
const open = defineModel({ type: Boolean });
const query = ref('');
const results = ref([]);
const state = ref('idle'); // idle | loading | done | failed
const active = ref(0);
let timer, request;
watch([query, open], () => {
    clearTimeout(timer);
    request?.abort();
    const q = query.value.trim();
    if (!open.value || q.length < 2) return (results.value = []), (state.value = 'idle');
    state.value = 'loading';
    timer = setTimeout(async () => {
        const mine = (request = new AbortController());
        try {
            const response = await fetch(`/w/${props.slug}/search?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal: mine.signal });
            if (!response.ok) throw new Error();
            results.value = await response.json();
            active.value = 0;
            state.value = 'done';
        } catch {
            if (!mine.signal.aborted) state.value = 'failed';
        }
    }, 150);
});
watch(open, (now) => now || (query.value = ''));
const go = (item) => {
    if (!item) return;
    open.value = false;
    router.visit(item.url);
};
const move = (step) => {
    if (!results.value.length) return;
    active.value = (active.value + step + results.value.length) % results.value.length;
    document.getElementById(`result-${active.value}`)?.scrollIntoView({ block: 'nearest' });
};
const shortcut = (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        open.value = !open.value;
    }
};
window.addEventListener('keydown', shortcut);
onUnmounted(() => window.removeEventListener('keydown', shortcut));
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogPortal>
            <DialogOverlay class="overlay" />
            <DialogContent class="dialog top-[12dvh]! max-w-xl! translate-y-0! overflow-hidden p-0!" :aria-describedby="undefined">
                <DialogTitle class="sr-only">{{ $t('Tìm trong workspace') }}</DialogTitle>
                <div class="flex items-center gap-2.5 border-b px-4">
                    <Icon name="search" class="text-muted-foreground size-4.5 shrink-0" />
                    <input v-model="query" role="combobox" :aria-label="$t('Tìm trong workspace')" :placeholder="$t('Tìm việc, tài liệu, dự án hoặc mã như WEB-12')" maxlength="100" aria-controls="results" :aria-expanded="results.length > 0" :aria-activedescendant="results.length ? `result-${active}` : null" class="h-12 min-w-0 flex-1 bg-transparent text-base outline-none md:text-sm" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="go(results[active])" />
                </div>
                <ul v-if="results.length" id="results" role="listbox" :aria-label="$t('Kết quả')" class="max-h-[60dvh] overflow-y-auto p-1.5">
                    <li v-for="(r, i) in results" :id="`result-${i}`" :key="r.type + r.id" role="option" :aria-selected="i === active" class="menu-item min-h-10!" :class="i === active && 'bg-muted'" @mousemove="active = i" @click="go(r)">
                        <OptionIcon v-if="r.type === 'task'" :option="find(STATUSES, r.status)" /><Icon v-else :name="r.type" class="text-muted-foreground" />
                        <span class="min-w-0 flex-1 truncate">{{ r.title }}</span><span class="text-muted-foreground max-w-40 shrink-0 truncate text-xs tabular-nums">{{ r.hint }}</span>
                    </li>
                </ul>
                <p v-else role="status" class="text-muted-foreground px-4 py-8 text-center">{{ { idle: $t('Gõ ít nhất 2 ký tự.'), loading: $t('Đang tìm…'), failed: $t('Chưa tìm được. Kiểm tra mạng rồi thử lại.'), done: $t('Không thấy gì khớp với “:value”.', { value: query.trim() }) }[state] }}</p>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
