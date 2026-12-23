<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Brand from '../Components/Brand.vue';
import LanguagePicker from '../Components/LanguagePicker.vue';
import Field from '../Components/Field.vue';

const props = defineProps({ token: String });
const form = useForm({ token: props.token, email: new URLSearchParams(location.search).get('email') ?? '', password: '' });
const sent = ref(false);
const submit = () => (props.token ? form.post('/reset-password', { onError: () => form.reset('password') }) : form.post('/forgot-password', { onSuccess: () => (sent.value = true) }));
</script>

<!-- Không có token: xin liên kết. Có token: đặt mật khẩu mới. -->
<template>
    <Head :title="token ? $t('Đặt mật khẩu mới') : $t('Quên mật khẩu')" />
    <main class="mx-auto grid min-h-dvh max-w-[100rem] lg:grid-cols-2 lg:p-4">
        <div class="grid place-items-center px-6 py-12 sm:px-10">
            <div class="grid w-full max-w-sm gap-8">
                <Brand />
                <div v-if="sent" role="status">
                    <h1 class="text-3xl">{{ $t('Kiểm tra email') }}</h1>
                    <p class="text-muted-foreground mt-3">{{ $t('Nếu :email có tài khoản, bạn sẽ nhận được liên kết đặt lại mật khẩu trong ít phút. Nhớ xem cả mục thư rác.', { email: form.email }) }}</p>
                    <p v-if="!$page.props.mail" class="bg-warning/10 mt-4 rounded-lg p-3">{{ $t('Máy chủ này chưa cài đặt gửi email. Hãy nhờ người quản lý máy chủ lấy liên kết cho bạn.') }}</p>
                    <button class="btn btn-outline mt-6 h-11 w-full" @click="sent = false">{{ $t('Gửi lại') }}</button>
                </div>
                <form v-else class="grid gap-4" @submit.prevent="submit">
                    <div class="mb-1"><h1 class="text-3xl">{{ token ? $t('Đặt mật khẩu mới') : $t('Quên mật khẩu') }}</h1><p v-if="!token" class="text-muted-foreground mt-2">{{ $t('Nhập email của tài khoản để nhận liên kết đặt lại mật khẩu.') }}</p></div>
                    <Field v-model="form.email" :label="$t('Email')" :placeholder="$t('ban@congty.vn')" type="email" required autocomplete="email" :error="form.errors.email" />
                    <Field v-if="token" v-model="form.password" :label="$t('Mật khẩu mới')" :placeholder="$t('Ít nhất 8 ký tự')" type="password" required minlength="8" autocomplete="new-password" :error="form.errors.password" />
                    <button class="btn btn-primary mt-1 h-11 w-full" :disabled="form.processing">{{ token ? $t('Đặt mật khẩu') : $t('Gửi liên kết') }}</button>
                </form>
                <p class="text-center"><Link :href="token ? '/forgot-password' : '/login'" class="text-primary font-medium underline-offset-4 hover:underline">{{ token ? $t('Xin liên kết mới') : $t('Quay lại đăng nhập') }}</Link></p>
                <LanguagePicker variant="ghost" class="mx-auto" />
            </div>
        </div>
        <div aria-hidden="true" class="bg-primary hidden rounded-2xl bg-cover bg-center lg:block" style="background-image: url('/brand/auth-art.webp')"></div>
    </main>
</template>
