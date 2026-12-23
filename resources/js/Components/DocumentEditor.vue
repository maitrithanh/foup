<script setup>
import { router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { ask } from '../lib';
import RichText from './RichText.vue';
import { lang, tr } from '../i18n';

const props = defineProps({ document: Object, url: String, canEdit: Boolean });
const title = ref(props.document.title);
let content = props.document.content;
let version = props.document.version;
let timer;

// Tự lưu sau khi ngừng gõ. Các lần lưu nối đuôi nhau để số phiên bản luôn khớp.
const state = ref('saved'); // saved | dirty | saving | conflict | failed
let dirty = false;
const save = () => {
    clearTimeout(timer);
    if (!dirty || state.value === 'saving' || state.value === 'conflict') return;
    dirty = false;
    state.value = 'saving';
    let next = 'failed';
    router.patch(props.url, { title: title.value.trim() || tr('Tài liệu chưa đặt tên'), content, version }, {
        async: true, preserveScroll: true, preserveState: true, only: ['documents', 'document'],
        onSuccess: () => { version++; next = 'saved'; },
        onError: (errors) => (next = errors.version ? 'conflict' : 'failed'),
        onFinish: () => {
            if (next === 'failed') dirty = true;
            state.value = next === 'saved' && dirty ? 'dirty' : next;
            if (state.value === 'dirty') save();
        },
    });
};
const touch = () => {
    dirty = true;
    if (state.value === 'saved' || state.value === 'failed') state.value = 'dirty';
    clearTimeout(timer);
    timer = setTimeout(save, 800);
};
const label = computed(() => ({ saved: tr('Đã lưu'), dirty: tr('Đang lưu…'), saving: tr('Đang lưu…'), failed: tr('Chưa lưu được') })[state.value]);

const warn = (e) => state.value !== 'saved' && e.preventDefault();
onMounted(() => window.addEventListener('beforeunload', warn));
onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', warn);
    save();
});
const remove = async () => {
    if (!(await ask(tr('Xoá “:value”?', { value: title.value }), tr('Tài liệu vào thùng rác, khôi phục được trong 30 ngày.'), tr('Xoá tài liệu')))) return;
    clearTimeout(timer);
    dirty = false;
    router.delete(props.url);
};
const time = (v) => new Date(v).toLocaleString(lang, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
const reload = () => location.reload();
</script>

<template>
    <article class="mx-auto max-w-6xl px-4 py-6 md:px-10">
        <div class="text-muted-foreground mb-3 flex min-h-8 items-center gap-3 text-xs">
            <span class="mr-auto">{{ document.editor ? $t(':name sửa lần cuối :time', { name: document.editor.name, time: time(document.updated_at) }) : $t('Sửa lần cuối :time', { time: time(document.updated_at) }) }}</span>
            <span v-if="canEdit && label" role="status">{{ label }}</span>
            <button v-if="state === 'failed'" class="btn btn-outline btn-sm" @click="save">{{ $t('Thử lại') }}</button>
            <button v-if="document.can_delete" class="btn btn-ghost btn-sm btn-icon" :aria-label="$t('Xoá tài liệu')" :title="$t('Xoá tài liệu')" @click="remove"><Trash2 /></button>
        </div>
        <div v-if="state === 'conflict'" role="alert" class="border-destructive/40 bg-destructive/5 mb-4 flex flex-wrap items-center gap-3 rounded-lg border p-3">
            <p class="min-w-60 flex-1">{{ $t('Người khác vừa sửa tài liệu này nên phần bạn gõ chưa được lưu. Sao chép phần đó lại rồi tải bản mới.') }}</p>
            <button class="btn btn-outline btn-sm" @click="reload">{{ $t('Tải bản mới') }}</button>
        </div>
        <textarea
            v-model="title" :aria-label="$t('Tên tài liệu')" :placeholder="$t('Tên tài liệu')" rows="1" maxlength="255" :readonly="!canEdit"
            class="field-sizing-content mb-3 block w-full resize-none rounded-md text-3xl leading-tight font-semibold tracking-tight outline-offset-4"
            @input="touch" @blur="save" @keydown.enter.prevent="$event.target.blur()"
        />
        <RichText plain :upload="url.replace(/\/docs\/\d+$/, '/files')" :html="document.content" :editable="canEdit" :label="$t('Nội dung tài liệu')" :placeholder="$t('Bắt đầu viết')" class="document" @change="content = $event; touch()" @save="save" />
    </article>
</template>
