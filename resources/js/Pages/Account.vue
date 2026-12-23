<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Avatar from '../Components/Avatar.vue';
import { setTheme, theme, THEMES } from '../theme';
import DrawingPicker from '../Components/DrawingPicker.vue';
import Field from '../Components/Field.vue';
import LanguagePicker from '../Components/LanguagePicker.vue';
import PageTabs from '../Components/PageTabs.vue';
import SettingSection from '../Components/SettingSection.vue';
import { ask, drawingIndex, toast } from '../lib';
import { tr } from '../i18n';

const page = usePage();
const { name, email } = page.props.user;
const form = useForm({ name, email, current_password: '' });
const avatar = useForm({});
const saveAvatar = (data) => avatar.transform(() => data).post('/account/avatar', { preserveScroll: true });
const newEmail = computed(() => form.email.trim().toLowerCase() !== page.props.user.email.toLowerCase());
const resend = () => router.post('/email/verify', {}, { preserveScroll: true, onError: (e) => toast(Object.values(e)[0], 'error') });
const secret = useForm({ password: '', current_password: '' });
const savePassword = () =>
    // Gửi kèm thông tin đang lưu, không phải phần đang sửa dở ở ô bên cạnh.
    secret.transform((d) => ({ name: page.props.user.name, email: page.props.user.email, ...d }))
        .put('/account', { preserveScroll: true, onSuccess: () => secret.reset() });
const removal = useForm({ password: '' });
const destroy = async () => (await ask(tr('Xoá hẳn tài khoản của bạn?'), tr('Bạn sẽ rời mọi workspace và không khôi phục được.'), tr('Xoá tài khoản'))) && removal.delete('/account', { preserveScroll: true, onError: () => removal.reset() });
</script>

<template>
    <PageTabs :title="$t('Tài khoản')" :label="$t('Tài khoản')" :tabs="[['/account', $t('Hồ sơ')], ['/account/mcp', $t('Kết nối AI')]]" />
    <div class="px-4 md:px-6">
        <SettingSection as="form" :title="$t('Hồ sơ')" :hint="$t('Tên và ảnh mọi người thấy, cùng email bạn dùng để đăng nhập.')" @submit.prevent="form.put('/account', { preserveScroll: true, onSuccess: () => form.reset('current_password') })">
            <div class="flex items-center gap-4">
                <Avatar :user="page.props.user" class="size-16!" />
                <DrawingPicker kind="avatars" :label="$t('Chọn ảnh đại diện')" :current="page.props.user.avatar?.includes('/') ? null : drawingIndex(page.props.user.avatar ?? page.props.user.id)" @pick="saveAvatar({ drawing: $event })" @file="saveAvatar({ file: $event })">{{ $t('Đổi ảnh đại diện') }}</DrawingPicker>
                <p class="text-muted-foreground max-sm:hidden">{{ $t('Ảnh PNG, JPG hoặc WebP, tự cắt vuông ở giữa.') }}</p>
            </div>
            <p v-if="avatar.errors.file || avatar.errors.drawing" role="alert" class="text-destructive">{{ avatar.errors.file || avatar.errors.drawing }}</p>
            <div class="grid gap-5 lg:grid-cols-2">
                <Field v-model="form.name" :label="$t('Tên')" :placeholder="$t('Nguyễn Văn A')" required maxlength="255" autocomplete="name" :error="form.errors.name" />
                <Field v-model="form.email" :label="$t('Email')" :placeholder="$t('ban@congty.vn')" type="email" required autocomplete="email" :error="form.errors.email" />
            </div>
            <Field v-if="newEmail" v-model="form.current_password" :label="$t('Mật khẩu hiện tại')" :placeholder="$t('Nhập mật khẩu đang dùng')" type="password" required autocomplete="current-password" :hint="$t('Cần để đổi email, vì liên kết đặt lại mật khẩu gửi tới đó.')" :error="form.errors.current_password" />
            <p v-else-if="!page.props.user.verified" class="bg-warning/10 rounded-lg p-3">{{ $t('Email này chưa được xác minh, nên bạn chưa thấy lời mời trong FoUp.') }} <button v-if="page.props.mail" type="button" class="text-primary font-medium hover:underline" @click="resend">{{ $t('Gửi lại thư xác minh') }}</button><template v-else>{{ $t('Bạn vẫn vào được workspace bằng liên kết mời.') }}</template></p>
            <button class="btn btn-primary justify-self-start" :disabled="form.processing">{{ $t('Lưu tài khoản') }}</button>
        </SettingSection>

        <SettingSection :title="$t('Giao diện')" :hint="$t('Chỉ áp dụng cho trình duyệt này.')">
                <div class="bg-muted grid max-w-md grid-cols-3 rounded-lg p-0.75" role="group" :aria-label="$t('Giao diện')">
                    <button
                        v-for="t in THEMES" :key="t.key" type="button" :aria-pressed="theme === t.key" @click="setTheme(t.key)"
                        class="flex h-9 items-center justify-center gap-1.5 rounded-md px-2 font-medium pointer-coarse:h-11" :class="theme === t.key ? 'bg-background text-primary' : 'text-muted-foreground hover:text-foreground'"
                    ><component :is="t.icon" class="size-4" aria-hidden="true" />{{ t.label }}</button>
                </div>
        </SettingSection>

        <SettingSection title="Ngôn ngữ / Language" :hint="$t('Áp dụng cho tài khoản của bạn, kể cả thư FoUp gửi.')">
            <LanguagePicker class="w-44" />
        </SettingSection>

        <SettingSection as="form" :title="$t('Mật khẩu')" :hint="$t('Dùng ít nhất 8 ký tự.')" @submit.prevent="savePassword">
                <Field v-model="secret.current_password" :label="$t('Mật khẩu hiện tại')" :placeholder="$t('Nhập mật khẩu đang dùng')" type="password" required autocomplete="current-password" :error="secret.errors.current_password" />
                <Field v-model="secret.password" :label="$t('Mật khẩu mới')" :placeholder="$t('Ít nhất 8 ký tự')" type="password" required autocomplete="new-password" :error="secret.errors.password" />
                <button class="btn btn-outline justify-self-start" :disabled="secret.processing">{{ $t('Đổi mật khẩu') }}</button>
        </SettingSection>

        <SettingSection as="form" :title="$t('Xoá tài khoản')" :hint="$t('Xoá hẳn ngay, không khôi phục được. Việc và bình luận bạn đã viết vẫn còn nhưng không kèm tên bạn.')" @submit.prevent="destroy">
            <Field v-model="removal.password" :label="$t('Nhập mật khẩu để xác nhận')" :placeholder="$t('Nhập mật khẩu đang dùng')" type="password" required autocomplete="current-password" class="max-w-sm" :error="removal.errors.password" />
            <button class="btn btn-destructive justify-self-start" :disabled="!removal.password || removal.processing">{{ $t('Xoá tài khoản') }}</button>
        </SettingSection>
    </div>
</template>
