<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import Brand from '../Components/Brand.vue';
import ConfirmDialog from '../Components/ConfirmDialog.vue';
import Field from '../Components/Field.vue';
import WorkspaceIcon from '../Components/WorkspaceIcon.vue';
import { ask } from '../lib';
import { tr } from '../i18n';

defineProps({ trashed: Array });

const page = usePage();
const form = useForm({ name: '' });
const destroy = async (w) =>
    (await ask(tr('Xoá vĩnh viễn :name?', { name: w.name }), tr('Mọi dự án, việc, tài liệu và tệp mất hẳn. Không thể hoàn tác.'), tr('Xoá vĩnh viễn'))) && router.delete(`/workspaces/${w.id}`);
</script>

<template>
    <Head :title="$t('Tạo workspace')" />
    <main class="bg-sidebar flex min-h-dvh flex-col items-center justify-center gap-6 px-4 py-10">
        <Brand />
        <form class="card grid w-full max-w-sm gap-4 p-6" @submit.prevent="form.post('/workspaces')">
            <div>
                <h1>{{ $t('Tạo workspace') }}</h1>
                <p class="text-muted-foreground mt-1.5">{{ $t('Nơi chứa dự án và thành viên của nhóm bạn. Nếu nhóm đã có workspace, hãy xin họ liên kết mời.') }}</p>
            </div>
            <Field v-model="form.name" :label="$t('Tên workspace')" :placeholder="$t('Tên công ty hoặc nhóm')" required maxlength="80" :error="form.errors.name" />
            <button class="btn btn-primary w-full" :disabled="form.processing">{{ $t('Tạo workspace') }}</button>
        </form>
        <section v-if="trashed.length" class="card w-full max-w-sm p-5">
            <h2>{{ $t('Workspace đã xoá') }}</h2>
            <ul class="mt-3 grid gap-3">
                <li v-for="w in trashed" :key="w.id" class="flex flex-wrap items-center gap-2">
                    <WorkspaceIcon :workspace="w" class="size-8!" /><span class="min-w-24 flex-1"><span class="block truncate font-medium">{{ w.name }}</span><span class="text-muted-foreground block text-xs">{{ $t('Còn :days ngày', { days: w.days }) }}</span></span>
                    <button class="btn btn-outline btn-sm" @click="router.post(`/workspaces/${w.id}/restore`)">{{ $t('Khôi phục') }}</button>
                    <button class="btn btn-danger btn-sm" :aria-label="$t('Xoá vĩnh viễn :name', { name: w.name })" @click="destroy(w)">{{ $t('Xoá hẳn') }}</button>
                </li>
            </ul>
        </section>
        <Link href="/" class="btn btn-ghost">{{ page.props.workspaces.length ? $t('Quay lại') : $t('Để sau') }}</Link>
        <ConfirmDialog />
    </main>
</template>
