<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Avatar from '../Components/Avatar.vue';
import { setTheme, theme, THEMES } from '../theme';
import DrawingPicker from '../Components/DrawingPicker.vue';
import Field from '../Components/Field.vue';
import { drawingIndex, toast } from '../lib';

const page = usePage();
const { id, name, email, avatar } = page.props.user;
const form = useForm({ name, email, avatar, current_password: '' });
const newEmail = computed(() => form.email.trim().toLowerCase() !== page.props.user.email.toLowerCase());
const resend = () => router.post('/email/verify', {}, { preserveScroll: true, onError: (e) => toast(Object.values(e)[0], 'error') });
const secret = useForm({ password: '', current_password: '' });
const savePassword = () =>
    // Gửi kèm thông tin đang lưu, không phải phần đang sửa dở ở ô bên cạnh.
    secret.transform((d) => ({ name: page.props.user.name, email: page.props.user.email, avatar: page.props.user.avatar, ...d }))
        .put('/account', { preserveScroll: true, onSuccess: () => secret.reset() });
</script>

<template>
    <Head title="Tài khoản" />
    <header class="page-header"><h1 class="text-base">Tài khoản</h1></header>
    <div class="page-grid">
        <form class="card grid gap-5 p-5" @submit.prevent="form.put('/account', { preserveScroll: true, onSuccess: () => form.reset('current_password') })">
            <h2>Hồ sơ</h2>
            <div class="flex items-center gap-4">
                <Avatar :user="{ id, avatar: form.avatar }" class="size-16!" />
                <DrawingPicker kind="avatars" label="Chọn ảnh đại diện" :current="drawingIndex(form.avatar ?? id)" @pick="form.avatar = $event">Đổi ảnh đại diện</DrawingPicker>
            </div>
            <div class="grid gap-5 lg:grid-cols-2">
                <Field v-model="form.name" label="Tên" placeholder="Nguyễn Văn A" required maxlength="255" autocomplete="name" :error="form.errors.name" />
                <Field v-model="form.email" label="Email" placeholder="ban@congty.vn" type="email" required autocomplete="email" :error="form.errors.email" />
            </div>
            <Field v-if="newEmail" v-model="form.current_password" label="Mật khẩu hiện tại" placeholder="Nhập mật khẩu đang dùng" type="password" required autocomplete="current-password" hint="Cần để đổi email, vì liên kết đặt lại mật khẩu gửi tới đó." :error="form.errors.current_password" />
            <p v-else-if="!page.props.user.verified" class="bg-warning/10 rounded-lg p-3">Email này chưa được xác minh, nên bạn chưa thấy lời mời trong FoUp. <button v-if="page.props.mail" type="button" class="text-primary font-medium hover:underline" @click="resend">Gửi lại thư xác minh</button><template v-else>Bạn vẫn vào được workspace bằng liên kết mời.</template></p>
            <button class="btn btn-primary justify-self-start" :disabled="form.processing">Lưu tài khoản</button>
        </form>

        <div class="grid gap-6">
            <section class="card p-5">
                <h2>Giao diện</h2>
                <p class="text-muted-foreground mt-1">Chỉ áp dụng cho trình duyệt này.</p>
                <div class="bg-muted mt-4 grid grid-cols-3 rounded-lg p-0.75" role="group" aria-label="Giao diện">
                    <button
                        v-for="t in THEMES" :key="t.key" type="button" :aria-pressed="theme === t.key" @click="setTheme(t.key)"
                        class="flex h-9 items-center justify-center gap-1.5 rounded-md px-2 font-medium pointer-coarse:h-11" :class="theme === t.key ? 'bg-background text-primary shadow-xs' : 'text-muted-foreground hover:text-foreground'"
                    ><component :is="t.icon" class="size-4" aria-hidden="true" />{{ t.label }}</button>
                </div>
            </section>
            <form class="card grid gap-5 p-5" @submit.prevent="savePassword">
                <h2>Đổi mật khẩu</h2>
                <Field v-model="secret.current_password" label="Mật khẩu hiện tại" placeholder="Nhập mật khẩu đang dùng" type="password" required autocomplete="current-password" :error="secret.errors.current_password" />
                <Field v-model="secret.password" label="Mật khẩu mới" placeholder="Ít nhất 8 ký tự" type="password" required autocomplete="new-password" :error="secret.errors.password" />
                <button class="btn btn-outline justify-self-start" :disabled="secret.processing">Đổi mật khẩu</button>
            </form>
            <section class="card flex flex-wrap items-center gap-4 p-5">
                <div class="min-w-48 flex-1"><h2>Kết nối AI</h2><p class="text-muted-foreground mt-1">Cho Claude, Codex hoặc Cursor làm việc trong FoUp thay bạn.</p></div>
                <Link href="/account/mcp" class="btn btn-outline">Mở</Link>
            </section>
        </div>
    </div>
</template>
