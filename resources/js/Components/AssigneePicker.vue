<script setup>
import { Check } from '@lucide/vue';
import { SelectContent, SelectItem, SelectItemIndicator, SelectItemText, SelectPortal, SelectRoot, SelectTrigger, SelectViewport } from 'reka-ui';
import { computed, ref } from 'vue';
import Avatar from './Avatar.vue';
import AvatarStack from './AvatarStack.vue';

const props = defineProps({ users: Array, assignees: Array, disabled: Boolean, defaultOpen: Boolean });
const emit = defineEmits(['save', 'close']);
// Người đang giữ việc nhưng không còn quyền sửa vẫn có tên trong danh sách để bỏ chọn được.
const options = computed(() => [...props.users, ...props.assignees.filter((a) => !props.users.some((u) => u.id === a.id))]);

// Chọn thoải mái khi menu mở, lưu một lần khi đóng.
const draft = ref(null);
let opened = []; // so với lúc mở, để thay đổi của người khác về giữa chừng không bị ghi đè
const selected = computed(() => draft.value ?? props.assignees.map((u) => u.id));
const shown = computed(() => options.value.filter((u) => selected.value.includes(u.id)));
const toggle = (open) => {
    if (open) return (draft.value = opened = props.assignees.map((u) => u.id));
    emit('close');
    if (!draft.value) return;
    if (draft.value.length !== opened.length || draft.value.some((id) => !opened.includes(id))) emit('save', draft.value);
    draft.value = null;
};
</script>

<template>
    <SelectRoot multiple :default-open="defaultOpen" :model-value="selected" :disabled @update:model-value="draft = $event" @update:open="toggle">
        <SelectTrigger
            :aria-label="$t('Người làm: :value', { value: shown.map((u) => u.name).join(', ') || $t('Chưa giao') })"
            class="btn btn-ghost btn-sm text-foreground h-auto! min-h-8 max-w-full py-1 font-normal disabled:opacity-100"
        >
            <template v-if="shown.length === 1"><Avatar :user="shown[0]" /><span class="truncate">{{ shown[0].name }}</span></template>
            <template v-else-if="shown.length"><AvatarStack :users="shown" /><span>{{ $t(':count người', { count: shown.length }) }}</span></template>
            <span v-else class="text-muted-foreground">{{ $t('Chưa giao') }}</span>
        </SelectTrigger>
        <SelectPortal>
            <SelectContent position="popper" :side-offset="4" align="start" class="menu">
                <SelectViewport>
                    <SelectItem v-for="u in options" :key="u.id" :value="u.id" class="menu-item pr-8">
                        <Avatar :user="u" /><SelectItemText>{{ u.name }}</SelectItemText>
                        <SelectItemIndicator class="absolute right-2"><Check /></SelectItemIndicator>
                    </SelectItem>
                </SelectViewport>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
