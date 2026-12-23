<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Brand from '../Components/Brand.vue';
import Field from '../Components/Field.vue';

const props = defineProps({ mode: String, inviteOnly: Boolean, errors: Object });
const isLogin = computed(() => props.mode === 'login');
const form = useForm({ name: '', email: new URLSearchParams(location.search).get('email') ?? '', password: '', remember: true });
</script>

<template>
    <Head :title="isLogin ? 'Đăng nhập' : 'Tạo tài khoản'" />
    <main class="mx-auto grid min-h-dvh max-w-[100rem] lg:grid-cols-2 lg:p-4">
        <div class="grid place-items-center px-6 py-12 sm:px-10">
            <div class="grid w-full max-w-sm gap-8">
                <Brand />
                <form class="grid gap-4" @submit.prevent="form.post(isLogin ? '/login' : '/register', { onError: () => form.reset('password') })">
                    <h1 class="mb-1 text-3xl">{{ isLogin ? 'Đăng nhập' : 'Tạo tài khoản' }}</h1>
                    <p v-if="errors?.session" role="alert" class="text-destructive">{{ errors.session }}</p>
                    <p v-if="inviteOnly" class="text-muted-foreground">Máy chủ này chỉ nhận người được mời. Hãy dùng đúng email đã nhận lời mời.</p>
                    <Field v-if="!isLogin" v-model="form.name" label="Tên" placeholder="Nguyễn Văn A" required maxlength="255" autocomplete="name" :error="form.errors.name" />
                    <Field v-model="form.email" label="Email" placeholder="ban@congty.vn" type="email" required autocomplete="email" :error="form.errors.email" />
                    <Field v-model="form.password" label="Mật khẩu" :placeholder="isLogin ? 'Nhập mật khẩu' : 'Tạo mật khẩu'" type="password" required :autocomplete="isLogin ? 'current-password' : 'new-password'" :hint="isLogin ? '' : 'Ít nhất 8 ký tự.'" :error="form.errors.password" />
                    <div v-if="isLogin" class="flex items-center justify-between gap-3"><label class="flex items-center gap-2"><input v-model="form.remember" type="checkbox" class="checkbox" />Giữ đăng nhập</label><Link :href="`/forgot-password${form.email ? `?email=${encodeURIComponent(form.email)}` : ''}`" class="text-primary font-medium underline-offset-4 hover:underline">Quên mật khẩu?</Link></div>
                    <button class="btn btn-primary mt-1 h-11 w-full" :disabled="form.processing">{{ isLogin ? 'Đăng nhập' : 'Tạo tài khoản' }}</button>
                </form>
                <p class="text-muted-foreground text-center">
                    {{ isLogin ? 'Chưa có tài khoản?' : 'Đã có tài khoản?' }}
                    <Link :href="(isLogin ? '/register' : '/login') + (form.email ? `?email=${encodeURIComponent(form.email)}` : '')" class="text-primary font-medium underline-offset-4 hover:underline">{{ isLogin ? 'Tạo tài khoản' : 'Đăng nhập' }}</Link>
                </p>
            </div>
        </div>
        <div aria-hidden="true" class="hidden rounded-2xl bg-primary bg-cover bg-center lg:block" style="background-image: url('/brand/auth-art.webp')"></div>
    </main>
</template>

