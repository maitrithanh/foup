<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import Brand from '../Components/Brand.vue';
import Field from '../Components/Field.vue';

const page = usePage();
const form = useForm({ name: '' });
</script>

<template>
    <Head title="Tạo workspace" />
    <main class="bg-sidebar flex min-h-dvh flex-col items-center justify-center gap-6 px-4 py-10">
        <Brand />
        <form class="card grid w-full max-w-sm gap-4 p-6" @submit.prevent="form.post('/workspaces')">
            <div>
                <h1>Tạo workspace</h1>
                <p class="text-muted-foreground mt-1.5">Nơi chứa dự án và thành viên của nhóm bạn. Nếu nhóm đã có workspace, hãy xin họ liên kết mời.</p>
            </div>
            <Field v-model="form.name" label="Tên workspace" placeholder="Tên công ty hoặc nhóm" required maxlength="80" :error="form.errors.name" />
            <button class="btn btn-primary w-full" :disabled="form.processing">Tạo workspace</button>
        </form>
        <Link href="/" class="btn btn-ghost">{{ page.props.workspaces.length ? 'Quay lại' : 'Để sau' }}</Link>
    </main>
</template>
