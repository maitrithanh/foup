<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, h } from 'vue';
import DrawingPicker from '../Components/DrawingPicker.vue';
import Field from '../Components/Field.vue';
import Picker from '../Components/Picker.vue';
import SettingSection from '../Components/SettingSection.vue';
import SettingsTabs from '../Components/SettingsTabs.vue';
import SwitchField from '../Components/SwitchField.vue';
import WorkspaceIcon from '../Components/WorkspaceIcon.vue';
import { FOLDER_COLORS } from '../folderIcons';
import { ask, drawingIndex, toast } from '../lib';
import { tr } from '../i18n';

defineProps({ mcpEnabled: Boolean, labels: Array });
const page = usePage();
const ws = computed(() => page.props.workspace);
const base = computed(() => `/w/${ws.value.slug}`);
const isOwner = computed(() => ws.value.role === 'owner');

const general = useForm({ name: ws.value.name });
const icon = useForm({});
const saveIcon = (data) => icon.transform(() => data).post(`${base.value}/icon`, { preserveScroll: true });
const setMcp = (mcp_enabled) => router.put(base.value, { mcp_enabled }, { preserveScroll: true });
const Dot = (props) => h('span', { class: `size-3! rounded-full ${props.class}` });
const colors = FOLDER_COLORS.map(([label, color], value) => ({ value, label, color, icon: Dot }));
const saveLabel = (l, data) => router.patch(`${base.value}/labels/${l.id}`, data, { preserveScroll: true, onError: (e) => toast(Object.values(e)[0], 'error') });
const renameLabel = (l, input) => {
    const name = input.value.trim();
    if (!name) input.value = l.name;
    else if (name !== l.name) saveLabel(l, { name });
};
const removeLabel = async (l) =>
    (await ask(tr('Xoá nhãn “:name”?', { name: l.name }), tr('Nhãn được gỡ khỏi mọi việc. Các việc vẫn còn.'), tr('Xoá nhãn'))) && router.delete(`${base.value}/labels/${l.id}`, { preserveScroll: true });
const removal = useForm({ confirm: '' });
</script>

<template>
    <SettingsTabs />
    <div class="px-4 md:px-6">
        <SettingSection title="Workspace" :hint="$t('Tên và icon mọi thành viên nhìn thấy.')">
            <div class="flex flex-wrap items-center gap-4">
                <WorkspaceIcon :workspace="ws" class="size-14!" />
                <DrawingPicker kind="workspaces" :label="$t('Chọn icon workspace')" :current="ws.icon?.includes('/') ? null : drawingIndex(ws.icon ?? ws.id)" @pick="saveIcon({ drawing: $event })" @file="saveIcon({ file: $event })">{{ $t('Đổi icon') }}</DrawingPicker>
                <p class="text-muted-foreground">{{ $t('Ảnh PNG, JPG hoặc WebP, tự cắt vuông ở giữa.') }}</p>
            </div>
            <p v-if="icon.errors.file || icon.errors.drawing" role="alert" class="text-destructive">{{ icon.errors.file || icon.errors.drawing }}</p>
            <form class="flex items-end gap-2" @submit.prevent="general.put(base, { preserveScroll: true })">
                <Field v-model="general.name" :label="$t('Tên workspace')" :placeholder="$t('Tên công ty hoặc nhóm')" required maxlength="80" class="w-full max-w-sm" :error="general.errors.name" />
                <button class="btn btn-primary" :disabled="general.processing">{{ $t('Lưu tên') }}</button>
            </form>
        </SettingSection>

        <SettingSection :title="$t('Nhãn')" :hint="$t('Dùng chung cho mọi dự án. Tạo nhãn mới ngay trong một việc.')">
            <ul v-if="labels.length" class="divide-y rounded-lg border">
                <li v-for="l in labels" :key="l.id" class="flex items-center gap-2 p-2">
                    <Picker variant="icon" :label="$t('Màu của :name', { name: l.name })" :options="colors" :model-value="l.color" @update:model-value="saveLabel(l, { color: $event })" />
                    <input :value="l.name" :aria-label="$t('Tên nhãn :name', { name: l.name })" :placeholder="$t('Tên nhãn')" maxlength="40" class="field h-8 min-w-0 flex-1" @change="renameLabel(l, $event.target)" @keydown.enter.prevent="$event.target.blur()" />
                    <button class="btn btn-danger btn-sm" :aria-label="$t('Xoá nhãn :name', { name: l.name })" @click="removeLabel(l)">{{ $t('Xoá') }}</button>
                </li>
            </ul>
            <p v-else class="text-muted-foreground">{{ $t('Chưa có nhãn nào.') }}</p>
        </SettingSection>

        <SettingSection :title="$t('Kết nối AI (MCP)')" :hint="$t('Khi bật, nội dung mà thành viên cho công cụ AI đọc sẽ được gửi tới nhà cung cấp AI họ dùng.')">
            <SwitchField :model-value="mcpEnabled" :label="$t('Cho phép kết nối vào workspace này')" :hint="$t('Mỗi người dùng mã riêng và giữ nguyên quyền của mình.')" @update:model-value="setMcp" />
        </SettingSection>

        <SettingSection v-if="isOwner" as="form" :title="$t('Xoá workspace')" :hint="$t('Workspace biến mất với mọi người. Bạn khôi phục được trong 30 ngày, ở trang Tạo workspace.')" @submit.prevent="removal.delete(base)">
            <Field v-model="removal.confirm" :label="$t('Nhập “:name” để xác nhận', { name: ws.name })" :placeholder="ws.name" class="max-w-sm" :error="removal.errors.confirm" autocomplete="off" />
            <button class="btn btn-destructive justify-self-start" :disabled="removal.confirm !== ws.name || removal.processing">{{ $t('Xoá workspace') }}</button>
        </SettingSection>
    </div>
</template>
