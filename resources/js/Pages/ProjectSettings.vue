<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, ref } from 'vue';
import { ChevronRight } from '@lucide/vue';
import Avatar from '../Components/Avatar.vue';
import Field from '../Components/Field.vue';
import Picker from '../Components/Picker.vue';
import PrivateSwitch from '../Components/PrivateSwitch.vue';
import { ask, PROJECT_ROLE, roleOptions, userOption } from '../lib';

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
const destroy = async () => (await ask(`Xoá dự án “${props.project.name}”?`, 'Mọi việc, tài liệu và bình luận bên trong cũng bị xoá. Không thể hoàn tác.', 'Xoá dự án')) && router.delete(base.value);
</script>

<template>
    <Head :title="`Cài đặt ${project.name}`" />
    <header class="page-header gap-1.5">
        <Link :href="base" class="text-muted-foreground hover:text-foreground truncate text-base">{{ project.name }}</Link>
        <ChevronRight class="text-muted-foreground size-4 shrink-0" aria-hidden="true" />
        <h1 class="shrink-0 text-base">Cài đặt</h1>
    </header>
    <div class="page-grid">
        <div class="grid min-w-0 content-start gap-6">
        <form class="card grid gap-4 p-5" @submit.prevent="form.put(base, { preserveScroll: true })">
            <Field v-model="form.name" label="Tên dự án" placeholder="Trang bán hàng" required maxlength="80" :error="form.errors.name" />
            <div class="grid gap-2">
                <span class="font-medium">Mô tả</span>
                <RichText :html="project.description" editable label="Mô tả" placeholder="Dự án này làm gì, cho ai" @change="form.description = $event" />
                <p v-if="form.errors.description" class="text-destructive">{{ form.errors.description }}</p>
            </div>
            <PrivateSwitch v-model="form.is_private" />
            <button class="btn btn-primary justify-self-start" :disabled="form.processing">Lưu dự án</button>
        </form>

        </div>

        <div class="grid min-w-0 content-start gap-6">
        <section class="card">
            <div class="p-5">
                <h2>Người trong dự án</h2>
                <p class="text-muted-foreground mt-1">
                    Chủ sở hữu và quản trị workspace luôn có toàn quyền.
                    {{ project.is_private ? 'Những người khác chỉ vào được khi có tên dưới đây.' : 'Mọi thành viên workspace đều làm việc được ở đây; thêm tên để đổi vai trò hoặc cho khách vào xem.' }}
                </p>
                <form v-if="candidates.length" class="mt-4 flex flex-wrap gap-2" @submit.prevent="add">
                    <Picker v-model="picked" class="w-60" label="Chọn người để thêm" placeholder="Chọn người" :options="candidates.map((u) => ({ ...userOption(u), label: u.role === 'guest' ? `${u.name} (khách)` : u.name }))" />
                    <button class="btn btn-primary" :disabled="!picked">Thêm vào dự án</button>
                </form>
            </div>
            <ul v-if="members.length" class="divide-y border-t">
                <li v-for="m in members" :key="m.id" class="flex min-h-14 flex-wrap items-center gap-3 px-5 py-2">
                    <Avatar :user="m" /><span class="min-w-32 flex-1 truncate font-medium">{{ m.name }}</span>
                    <span v-if="guestIds.includes(m.id)" class="badge">Khách, chỉ xem</span>
                    <Picker v-else class="w-34" :label="`Vai trò của ${m.name}`" :options="roleOptions(PROJECT_ROLE)" :model-value="m.role" @update:model-value="setRole(m.id, $event)" />
                    <button class="btn btn-danger btn-sm" @click="router.delete(`${base}/members/${m.id}`, { preserveScroll: true })">Xoá</button>
                </li>
            </ul>
        </section>

        <section class="card border-destructive/40 flex flex-wrap items-center justify-between gap-4 p-5">
            <div><h2>Xoá dự án</h2><p class="text-muted-foreground mt-1">Xoá vĩnh viễn mọi việc, tài liệu và bình luận trong dự án.</p></div>
            <button class="btn btn-destructive" @click="destroy">Xoá dự án</button>
        </section>
        </div>
    </div>
</template>
