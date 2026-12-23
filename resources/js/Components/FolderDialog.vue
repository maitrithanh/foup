<script setup>
import { useForm } from '@inertiajs/vue3';
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';
import { computed, ref, watch } from 'vue';
import { FOLDER_COLORS, FOLDER_ICONS, folderColor } from '../folderIcons';
import Field from './Field.vue';
import FolderIcon from './FolderIcon.vue';

/** folder: null = đang đóng, {} = tạo mới, có id = sửa. */
const props = defineProps({ workspace: Object });
const folder = defineModel();
const form = useForm({ name: '', icon: null, color: null, file: null, project_ids: [] });
const draft = computed(() => ({ id: folder.value?.id, name: form.name, icon: form.icon, color: form.color }));
const preview = ref('');
const input = ref();
const useFile = (file) => {
    URL.revokeObjectURL(preview.value);
    form.file = file ?? null;
    preview.value = file ? URL.createObjectURL(file) : '';
};
const useIcon = (icon) => {
    useFile(null);
    form.icon = icon;
};
const isImage = computed(() => !!form.file || !!form.icon?.includes('/'));
watch(folder, (f) => {
    if (!f) return;
    form.clearErrors();
    useFile(null);
    form.name = f.name ?? '';
    form.icon = f.icon ?? null;
    form.color = f.color ?? null;
    form.project_ids = f.id ? props.workspace.projects.filter((p) => p.folder_id === f.id).map((p) => p.id) : [];
});
const save = () => {
    const url = `/w/${props.workspace.slug}/folders`;
    const options = { preserveScroll: true, onSuccess: () => (folder.value = null) };
    // PHP chỉ đọc được tệp ở POST, nên sửa thì gửi kèm _method.
    form.transform((d) => ({ ...d, project_ids: d.project_ids.length ? d.project_ids : null, ...(folder.value.id && { _method: 'put' }) }))
        .post(folder.value.id ? `${url}/${folder.value.id}` : url, options);
};
const otherFolder = (p) => p.folder_id && p.folder_id !== folder.value?.id && props.workspace.folders.find((f) => f.id === p.folder_id)?.name;
</script>

<template>
    <DialogRoot :open="!!folder" @update:open="$event || (folder = null)">
        <DialogPortal>
            <DialogOverlay class="overlay" />
            <DialogContent class="dialog max-h-[calc(100dvh-2rem)] overflow-y-auto">
                <DialogTitle class="text-base font-semibold">{{ folder?.id ? $t('Sửa thư mục') : $t('Tạo thư mục') }}</DialogTitle>
                <DialogDescription class="text-muted-foreground mt-1">{{ $t('Gom nhiều dự án vào một chỗ. Quyền xem từng dự án không đổi.') }}</DialogDescription>
                <form class="mt-5 grid gap-4" @submit.prevent="save">
                    <Field v-model="form.name" :label="$t('Tên thư mục')" :placeholder="$t('Kinh doanh')" required maxlength="80" :error="form.errors.name" />
                    <fieldset>
                        <legend class="mb-2 font-medium">Icon</legend>
                        <div class="flex items-center gap-3">
                            <FolderIcon :folder="draft" :preview class="size-12 rounded-xl! text-xl" />
                            <div class="flex flex-wrap gap-2" :class="isImage && 'invisible'">
                                <button v-for="([label, bg], i) in FOLDER_COLORS" :key="i" type="button" class="ring-offset-popover size-6 rounded-full ring-offset-2 pointer-coarse:size-8" :class="[bg, folderColor(draft) === i && 'ring-ring ring-2']" :aria-label="$t('Màu :label', { label })" :title="label" :aria-pressed="folderColor(draft) === i" @click="form.color = i" />
                            </div>
                        </div>
                        <div class="mt-3 grid grid-cols-8 gap-1">
                            <button type="button" class="hover:bg-muted grid h-9 place-items-center rounded-md font-semibold" :class="!isImage && !form.icon && 'bg-primary/10 text-primary'" :aria-label="$t('Chữ cái đầu')" :title="$t('Chữ cái đầu')" :aria-pressed="!isImage && !form.icon" @click="useIcon(null)">{{ [...(form.name || 'A')][0].toUpperCase() }}</button>
                            <button v-for="([label, d], key) in FOLDER_ICONS" :key type="button" class="hover:bg-muted grid h-9 place-items-center rounded-md" :class="!isImage && form.icon === key ? 'bg-primary/10 text-primary' : 'text-muted-foreground'" :aria-label="label" :title="label" :aria-pressed="!isImage && form.icon === key" @click="useIcon(key)"><svg viewBox="0 0 24 24" fill="currentColor" class="size-5" aria-hidden="true"><path :d /></svg></button>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm mt-2" @click="input.click()">{{ isImage ? $t('Đổi ảnh khác') : $t('Tải ảnh lên') }}</button>
                        <input ref="input" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" :aria-label="$t('Ảnh thư mục')" @change="$event.target.files[0] && useFile($event.target.files[0]); $event.target.value = ''" />
                        <p v-if="form.errors.file || form.errors.icon" role="alert" class="text-destructive mt-1.5">{{ form.errors.file || form.errors.icon }}</p>
                    </fieldset>
                    <fieldset v-if="workspace.projects.length">
                        <legend class="mb-2 font-medium">{{ $t('Dự án trong thư mục') }}</legend>
                        <div class="max-h-44 overflow-y-auto rounded-lg border p-1">
                            <label v-for="p in workspace.projects" :key="p.id" class="hover:bg-muted/60 flex min-h-9 items-center gap-2.5 rounded-md px-2">
                                <input v-model="form.project_ids" type="checkbox" :value="p.id" class="checkbox" />
                                <span class="min-w-0 flex-1 truncate">{{ p.name }}</span>
                                <span v-if="otherFolder(p)" class="text-muted-foreground max-w-32 truncate text-xs">{{ $t('đang ở :value', { value: otherFolder(p) }) }}</span>
                            </label>
                        </div>
                    </fieldset>
                    <div class="flex justify-end gap-2">
                        <DialogClose type="button" class="btn btn-outline">{{ $t('Huỷ') }}</DialogClose>
                        <button class="btn btn-primary" :disabled="form.processing">{{ folder?.id ? $t('Lưu thư mục') : $t('Tạo thư mục') }}</button>
                    </div>
                </form>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
