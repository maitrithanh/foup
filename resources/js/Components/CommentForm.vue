<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import { Paperclip, X } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import { fileSize, plain, toast } from '../lib';
import Avatar from './Avatar.vue';
import { tr } from '../i18n';

/** Ô viết bình luận: gõ @ để nhắc tên, đính kèm bằng nút, kéo thả hoặc dán ảnh. */
const props = defineProps({ url: String, people: Array });
const page = usePage();
const form = useForm({ body: '', files: [] });
const input = ref();
const ready = computed(() => (form.body.trim() || form.files.length) && !form.processing);
const submit = () => ready.value && form.post(props.url, {
    preserveScroll: true,
    onSuccess: () => form.reset(),
    onError: (e) => toast(Object.values(e)[0], 'error'),
});

const addFiles = (list) => {
    const files = [...form.files, ...list];
    // Cả bình luận gửi trong một yêu cầu, nên tính tổng.
    if (files.reduce((sum, f) => sum + f.size, 0) > page.props.maxUpload) return toast(tr('Tệp trong một bình luận tối đa :value', { value: fileSize(page.props.maxUpload) }), 'error');
    form.files = files.slice(0, 10);
};
const paste = (e) => e.clipboardData.files.length && (e.preventDefault(), addFiles(e.clipboardData.files));

const mention = ref(null); // { start, query }
const active = ref(0);
const matches = computed(() => (mention.value ? props.people.filter((u) => plain(u.name).includes(plain(mention.value.query))).slice(0, 6) : []));
const detect = () => {
    const before = form.body.slice(0, input.value.selectionStart);
    const m = before.match(/(?:^|[\s(])@([^@\n]{0,30})$/u);
    mention.value = m ? { start: before.length - m[1].length - 1, query: m[1] } : null;
    active.value = 0;
};
const pick = async (user) => {
    const { start, query } = mention.value;
    form.body = `${form.body.slice(0, start)}@${user.name} ${form.body.slice(start + 1 + query.length)}`;
    mention.value = null;
    await nextTick();
    input.value.focus();
    input.value.setSelectionRange(start + user.name.length + 2, start + user.name.length + 2);
};
const key = (e) => {
    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) return e.preventDefault(), submit();
    if (!matches.value.length || e.isComposing) return;
    const step = { ArrowDown: 1, ArrowUp: -1 }[e.key];
    if (step) active.value = (active.value + step + matches.value.length) % matches.value.length;
    else if (e.key === 'Enter' || e.key === 'Tab') pick(matches.value[active.value]);
    else if (e.key === 'Escape') mention.value = null;
    else return;
    e.preventDefault();
    e.stopPropagation(); // Esc chỉ đóng gợi ý, không đóng cả popup
};
</script>

<template>
    <form class="relative shrink-0 px-4 pb-4" @submit.prevent="submit" @dragover.prevent @drop.prevent="addFiles($event.dataTransfer.files)">
        <ul v-if="matches.length" id="mentions" role="listbox" :aria-label="$t('Nhắc tên')" class="menu absolute inset-x-4 bottom-full mb-1">
            <li v-for="(u, i) in matches" :id="`mention-${i}`" :key="u.id" role="option" :aria-selected="i === active" class="menu-item" :class="i === active && 'bg-muted'" @mousedown.prevent="pick(u)" @mousemove="active = i"><Avatar :user="u" /><span class="truncate">{{ u.name }}</span></li>
        </ul>
        <div class="bg-background focus-within:border-ring focus-within:ring-ring/30 rounded-xl border focus-within:ring-3">
            <textarea
                ref="input" v-model="form.body" :aria-label="$t('Bình luận')" :placeholder="$t('Viết bình luận, gõ @ để nhắc tên')" maxlength="5000" rows="1"
                :aria-expanded="matches.length > 0" aria-autocomplete="list" aria-controls="mentions" :aria-activedescendant="matches.length ? `mention-${active}` : null"
                class="field-sizing-content block max-h-48 min-h-10 w-full resize-none bg-transparent px-3 pt-2.5 text-base outline-none md:text-sm" @input="detect" @click="detect" @blur="mention = null" @paste="paste" @keydown="key"
            />
            <ul v-if="form.files.length" class="flex flex-wrap gap-1 px-3 pt-2">
                <li v-for="(f, i) in form.files" :key="i" class="bg-muted flex max-w-full items-center gap-1 rounded-md py-0.5 pr-1 pl-2 text-xs"><span class="truncate">{{ f.name }}</span><button type="button" class="hover:text-destructive grid size-5 shrink-0 place-items-center" :aria-label="$t('Bỏ :name', { name: f.name })" @click="form.files = form.files.filter((x) => x !== f)"><X class="size-3" /></button></li>
            </ul>
            <div class="flex items-center gap-2 p-1.5">
                <label class="btn btn-ghost btn-sm btn-icon cursor-pointer focus-within:ring-3 focus-within:ring-ring/30" :title="$t('Đính kèm tệp')"><Paperclip /><input type="file" multiple class="sr-only" :aria-label="$t('Đính kèm vào bình luận')" @change="addFiles($event.target.files); $event.target.value = ''" /></label>
                <span class="text-muted-foreground mr-auto text-xs pointer-coarse:invisible">{{ form.processing && form.files.length ? $t('Đang tải lên…') : $t('Ctrl + Enter để gửi') }}</span>
                <button class="btn btn-primary btn-sm" :aria-label="$t('Gửi bình luận')" :disabled="!ready">{{ $t('Gửi') }}</button>
            </div>
        </div>
    </form>
</template>
