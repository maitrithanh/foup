<script setup>
import { Check, Plus } from '@lucide/vue';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { computed, ref } from 'vue';
import { FOLDER_COLORS } from '../folderIcons';
import LabelChip from './LabelChip.vue';

/** Chọn nhãn có sẵn hoặc gõ tên mới. Chọn thoải mái khi mở, lưu một lần khi đóng. */
const props = defineProps({ labels: Array, selected: Array, disabled: Boolean });
const emit = defineEmits(['save']);
const draft = ref(null);
let opened = []; // so với lúc mở, để thay đổi của người khác về giữa chừng không bị ghi đè
const query = ref('');
const chosen = computed(() => draft.value ?? props.selected);
const has = (l) => chosen.value.some((c) => c.name === l.name);
const same = (a, b) => a.localeCompare(b, 'vi', { sensitivity: 'base' }) === 0;
// Nhãn mới gõ cũng nằm trong danh sách để bỏ chọn được; màu tạm giống cách server chọn màu.
const all = computed(() => [...props.labels, ...chosen.value.filter((c) => !props.labels.some((l) => l.name === c.name))]);
const shown = computed(() => all.value.filter((l) => l.name.toLowerCase().includes(query.value.trim().toLowerCase())));
const fresh = computed(() => query.value.trim() && !all.value.some((l) => same(l.name, query.value.trim())));
const toggle = (l) => (draft.value = has(l) ? chosen.value.filter((c) => c.name !== l.name) : [...chosen.value, l]);
const create = () => {
    toggle({ name: query.value.trim(), color: all.value.length % FOLDER_COLORS.length });
    query.value = '';
};
const enter = () => (fresh.value ? create() : shown.value.length && toggle(shown.value[0]));
const change = (open) => {
    query.value = '';
    if (open) return (draft.value = opened = [...props.selected]);
    const names = (list) => list.map((l) => l.name).sort().join('\n');
    if (draft.value && names(draft.value) !== names(opened)) emit('save', draft.value);
    draft.value = null;
};
</script>

<template>
    <PopoverRoot @update:open="change">
        <PopoverTrigger :disabled :aria-label="$t('Nhãn: :value', { value: chosen.map((l) => l.name).join(', ') || $t('chưa có') })" class="btn btn-ghost btn-sm text-foreground h-auto! min-h-8 max-w-full flex-wrap justify-start gap-1 py-1 font-normal disabled:opacity-100">
            <LabelChip v-for="l in chosen" :key="l.name" :label="l" />
            <span v-if="!chosen.length" class="text-muted-foreground">{{ $t('Chưa có') }}</span>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent align="start" :side-offset="4" class="menu w-60">
                <input v-model="query" :aria-label="$t('Tìm hoặc tạo nhãn')" :placeholder="$t('Tìm hoặc tạo nhãn')" maxlength="40" class="field mb-1 h-8" @keydown.enter.prevent="enter" />
                <div class="max-h-60 overflow-y-auto" role="group" :aria-label="$t('Nhãn')">
                    <button v-for="l in shown" :key="l.name" type="button" role="checkbox" :aria-checked="has(l)" class="menu-item hover:bg-muted focus-visible:bg-muted" @click="toggle(l)">
                        <span class="size-2.5 shrink-0 rounded-full" :class="FOLDER_COLORS[l.color][1]" /><span class="min-w-0 flex-1 truncate text-left">{{ l.name }}</span><Check v-if="has(l)" />
                    </button>
                    <button v-if="fresh" type="button" class="menu-item hover:bg-muted focus-visible:bg-muted" @click="create"><Plus /><span class="truncate">{{ $t('Tạo “:value”', { value: query.trim() }) }}</span></button>
                    <p v-else-if="!shown.length" class="text-muted-foreground px-2 py-1.5">{{ $t('Gõ tên để tạo nhãn đầu tiên.') }}</p>
                </div>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
