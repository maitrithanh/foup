<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, ref } from 'vue';
import Avatar from '../Components/Avatar.vue';
import Field from '../Components/Field.vue';
import Picker from '../Components/Picker.vue';
import ProjectHeader from '../Components/ProjectHeader.vue';
import PrivateSwitch from '../Components/PrivateSwitch.vue';
import SettingSection from '../Components/SettingSection.vue';
import { ask, PROJECT_ROLE, roleOptions, userOption } from '../lib';
import { tr } from '../i18n';

const RichText = defineAsyncComponent(() => import('../Components/RichText.vue'));

const props = defineProps({ project: Object, members: Array, candidates: Array, guestIds: Array });
const base = computed(() => `/w/${usePage().props.workspace.slug}/p/${props.project.key}`);
const form = useForm({ name: props.project.name, description: props.project.description ?? '', is_private: props.project.is_private });
const picked = ref();
const setRole = (id, role) => router.put(`${base.value}/members/${id}`, { role }, { preserveScroll: true });
const add = () => {
    const user = props.candidates.find((u) => u.id === picked.value);
    if (user) setRole(user.id, user.role === 'guest' ? 'viewer' : 'member');
    picked.value = undefined;
};
const destroy = async () => (await ask(tr('Xoá dự án “:name”?', { name: props.project.name }), tr('Dự án vào thùng rác cùng mọi việc và tài liệu, khôi phục được trong 30 ngày.'), tr('Xoá dự án'))) && router.delete(base.value);
</script>

<template>
    <Head :title="$t('Cài đặt :name', { name: project.name })" />
    <ProjectHeader :project current="settings" />
    <div class="px-4 md:px-6">
        <SettingSection as="form" :title="$t('Thông tin dự án')" :hint="$t('Tên, mô tả và ai được thấy dự án.')" @submit.prevent="form.put(base, { preserveScroll: true })">
            <Field v-model="form.name" :label="$t('Tên dự án')" :placeholder="$t('Trang bán hàng')" required maxlength="80" :error="form.errors.name" />
            <div class="grid gap-2">
                <span class="font-medium">{{ $t('Mô tả') }}</span>
                <RichText :html="project.description" editable :label="$t('Mô tả')" :placeholder="$t('Dự án này làm gì, cho ai')" @change="form.description = $event" />
                <p v-if="form.errors.description" class="text-destructive">{{ form.errors.description }}</p>
            </div>
            <PrivateSwitch v-model="form.is_private" />
            <button class="btn btn-primary justify-self-start" :disabled="form.processing">{{ $t('Lưu dự án') }}</button>
        </SettingSection>

        <SettingSection :title="$t('Người trong dự án')" :hint="$t('Chủ sở hữu và quản trị workspace luôn có toàn quyền. :value', { value: project.is_private ? $t('Những người khác chỉ vào được khi có tên ở đây.') : $t('Mọi thành viên workspace đều làm việc được ở đây; thêm tên để đổi vai trò hoặc cho khách vào xem.') })">
            <form v-if="candidates.length" class="flex flex-wrap gap-2" @submit.prevent="add">
                <Picker v-model="picked" class="w-60" :label="$t('Chọn người để thêm')" :placeholder="$t('Chọn người')" :options="candidates.map((u) => ({ ...userOption(u), label: u.role === 'guest' ? $t(':name (khách)', { name: u.name }) : u.name }))" />
                <button class="btn btn-primary" :disabled="!picked">{{ $t('Thêm vào dự án') }}</button>
            </form>
            <ul v-if="members.length" class="divide-y rounded-lg border">
                <li v-for="m in members" :key="m.id" class="flex min-h-13 flex-wrap items-center gap-3 px-3 py-2">
                    <Avatar :user="m" /><span class="min-w-32 flex-1 truncate font-medium">{{ m.name }}</span>
                    <span v-if="guestIds.includes(m.id)" class="badge">{{ $t('Khách, chỉ xem') }}</span>
                    <Picker v-else class="w-34" :label="$t('Vai trò của :name', { name: m.name })" :options="roleOptions(PROJECT_ROLE)" :model-value="m.role" @update:model-value="setRole(m.id, $event)" />
                    <button class="btn btn-danger btn-sm" @click="router.delete(`${base}/members/${m.id}`, { preserveScroll: true })">{{ $t('Xoá') }}</button>
                </li>
            </ul>
        </SettingSection>

        <SettingSection :title="$t('Xoá dự án')" :hint="$t('Dự án vào thùng rác và khôi phục được trong 30 ngày.')">
            <button class="btn btn-destructive justify-self-start" @click="destroy">{{ $t('Xoá dự án') }}</button>
        </SettingSection>
    </div>
</template>
