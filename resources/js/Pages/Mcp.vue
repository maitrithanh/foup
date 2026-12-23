<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { Check, Copy } from '@lucide/vue';
import { computed, ref } from 'vue';
import Field from '../Components/Field.vue';
import PageTabs from '../Components/PageTabs.vue';
import Picker from '../Components/Picker.vue';
import SettingSection from '../Components/SettingSection.vue';
import SwitchField from '../Components/SwitchField.vue';
import { ask, day, toast } from '../lib';
import { lang, tr } from '../i18n';

const props = defineProps({ url: String, allowed: Array, tokens: Array });
const form = useForm({ name: '', writes: true, days: 90 });
const token = ref('');
const create = () =>
    form.transform((d) => ({ ...d, days: d.days || null })).post('/account/mcp', {
        preserveScroll: true,
        onFlash: (flash) => (token.value = flash.token ?? ''),
        onSuccess: () => form.reset('name'),
    });
const expiry = [{ value: 30, label: tr('30 ngày') }, { value: 90, label: tr('90 ngày') }, { value: 365, label: tr('1 năm') }, { value: 0, label: tr('Không hết hạn') }];
const revoke = async (t) =>
    (await ask(tr('Thu hồi “:name”?', { name: t.name }), tr('Công cụ đang dùng mã này sẽ mất kết nối ngay.'), tr('Thu hồi'))) && router.delete(`/account/mcp/${t.id}`, { preserveScroll: true, onSuccess: () => (token.value = '') });

const client = ref('claude');
const clients = { claude: 'Claude Code', codex: 'Codex', cursor: 'Cursor', vscode: 'VS Code' };
const guide = computed(() => {
    const auth = `Bearer ${token.value || tr('MÃ_TRUY_CẬP')}`;
    const json = (value) => JSON.stringify(value, null, 2);
    return {
        claude: [tr('Chạy lệnh này trong terminal:'), `claude mcp add --scope user --transport http foup ${props.url} --header "Authorization: ${auth}"`],
        codex: [tr('Thêm vào ~/.codex/config.toml:'), `[mcp_servers.foup]\nurl = "${props.url}"\nhttp_headers = { "Authorization" = "${auth}" }`],
        cursor: [tr('Thêm vào ~/.cursor/mcp.json:'), json({ mcpServers: { foup: { url: props.url, headers: { Authorization: auth } } } })],
        vscode: [tr('Chạy lệnh “MCP: Open User Configuration” rồi thêm:'), json({ servers: { foup: { type: 'http', url: props.url, headers: { Authorization: auth } } } })],
    }[client.value];
});

const copied = ref('');
const copy = async (key, text) => {
    try {
        await navigator.clipboard.writeText(text);
        copied.value = key;
        toast(tr('Đã sao chép'));
        setTimeout(() => (copied.value = ''), 2000);
    } catch {
        prompt(tr('Sao chép'), text);
    }
};
</script>

<template>
    <PageTabs :title="$t('Tài khoản')" :label="$t('Tài khoản')" :tabs="[['/account', $t('Hồ sơ')], ['/account/mcp', $t('Kết nối AI')]]" />
    <div class="px-4 md:px-6">
        <SettingSection :title="$t('Mã truy cập')" :hint="$t('Cho Claude, Codex, Cursor và công cụ khác hỗ trợ MCP đọc, tạo và sửa việc thay bạn. Công cụ chỉ thấy những gì bạn thấy và không xoá được gì.')">
            <p>{{ allowed.length ? $t('Workspace cho phép kết nối: :value.', { value: allowed.join(', ') }) : $t('Chưa workspace nào của bạn cho phép kết nối. Chủ sở hữu hoặc quản trị bật trong Thành viên và cài đặt, mục Cài đặt chung.') }}</p>
            <form class="grid gap-4" @submit.prevent="create">
                <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_11rem]">
                    <Field v-model="form.name" :label="$t('Dùng cho')" :placeholder="$t('Claude trên máy công ty')" required maxlength="80" :error="form.errors.name" />
                    <div class="grid content-start gap-2"><span class="font-medium">{{ $t('Thời hạn') }}</span><Picker v-model="form.days" :label="$t('Thời hạn')" :options="expiry" /></div>
                </div>
                <SwitchField v-model="form.writes" :label="$t('Cho phép tạo và sửa')" :hint="$t('Tắt đi thì công cụ chỉ đọc được.')" />
                <button class="btn btn-primary justify-self-start" :disabled="form.processing">{{ $t('Tạo mã') }}</button>
            </form>
            <div v-if="token" role="status" class="border-primary/30 bg-primary/5 rounded-lg border p-3">
                <p class="font-medium">{{ $t('Sao chép mã ngay, bạn sẽ không xem lại được.') }}</p>
                <div class="mt-2 flex items-center gap-2">
                    <code class="min-w-0 flex-1 break-all">{{ token }}</code>
                    <button type="button" class="btn btn-outline btn-sm" @click="copy('token', token)"><component :is="copied === 'token' ? Check : Copy" />{{ copied === 'token' ? $t('Đã sao chép') : $t('Sao chép') }}</button>
                </div>
            </div>
        </SettingSection>

        <SettingSection v-if="tokens.length" :title="$t('Mã đang có')" :hint="$t('Thu hồi mã không còn dùng.')">
            <ul class="divide-y rounded-lg border">
                <li v-for="t in tokens" :key="t.id" class="flex flex-wrap items-center gap-x-3 gap-y-1 px-3 py-2.5">
                    <span class="min-w-40 flex-1">
                        <span class="block font-medium break-words">{{ t.name }}</span>
                        <span class="text-muted-foreground block text-xs">{{ t.last_used_at ? $t('Dùng lần cuối :value', { value: day(t.last_used_at) }) : $t('Chưa dùng') }}, {{ t.expired ? $t('đã hết hạn') : t.expires_at ? $t('hết hạn :value', { value: new Date(t.expires_at).toLocaleDateString(lang) }) : $t('không hết hạn') }}</span>
                    </span>
                    <span class="badge">{{ t.writes ? $t('Đọc và sửa') : $t('Chỉ đọc') }}</span>
                    <button class="btn btn-danger btn-sm" :aria-label="$t('Thu hồi :name', { name: t.name })" @click="revoke(t)">{{ $t('Thu hồi') }}</button>
                </li>
            </ul>
        </SettingSection>

        <SettingSection :title="$t('Thêm vào công cụ')" :hint="$t('Chọn công cụ bạn dùng rồi sao chép cấu hình.')">
                <Picker v-model="client" class="w-40" :label="$t('Công cụ')" :options="Object.entries(clients).map(([value, label]) => ({ value, label }))" />
            <div class="flex min-h-8 items-center justify-between gap-3">
                <p>{{ guide[0] }}</p>
                <button class="btn btn-outline btn-sm" @click="copy('guide', guide[1])"><component :is="copied === 'guide' ? Check : Copy" />{{ copied === 'guide' ? $t('Đã sao chép') : $t('Sao chép') }}</button>
            </div>
            <pre tabindex="0" :aria-label="$t('Cấu hình')" class="bg-muted overflow-x-auto rounded-lg p-3 text-xs leading-relaxed">{{ guide[1] }}</pre>
            <p class="text-muted-foreground">{{ token ? $t('Đoạn trên đã có sẵn mã vừa tạo. Đừng đưa nó vào git.') : $t('Tạo mã ở trên để điền sẵn vào đây.') }}</p>
        </SettingSection>
    </div>
</template>
