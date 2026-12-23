<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Copy } from '@lucide/vue';
import { computed, ref } from 'vue';
import Field from '../Components/Field.vue';
import Picker from '../Components/Picker.vue';
import SwitchField from '../Components/SwitchField.vue';
import { ask, day, toast } from '../lib';

const props = defineProps({ url: String, allowed: Array, tokens: Array });
const form = useForm({ name: '', writes: true, days: 90 });
const token = ref('');
const create = () =>
    form.transform((d) => ({ ...d, days: d.days || null })).post('/account/mcp', {
        preserveScroll: true,
        onFlash: (flash) => (token.value = flash.token ?? ''),
        onSuccess: () => form.reset('name'),
    });
const expiry = [{ value: 30, label: '30 ngày' }, { value: 90, label: '90 ngày' }, { value: 365, label: '1 năm' }, { value: 0, label: 'Không hết hạn' }];
const revoke = async (t) =>
    (await ask(`Thu hồi “${t.name}”?`, 'Công cụ đang dùng mã này sẽ mất kết nối ngay.', 'Thu hồi')) && router.delete(`/account/mcp/${t.id}`, { preserveScroll: true, onSuccess: () => (token.value = '') });

const client = ref('claude');
const clients = { claude: 'Claude Code', codex: 'Codex', cursor: 'Cursor', vscode: 'VS Code' };
const guide = computed(() => {
    const auth = `Bearer ${token.value || 'MÃ_TRUY_CẬP'}`;
    const json = (value) => JSON.stringify(value, null, 2);
    return {
        claude: ['Chạy lệnh này trong terminal:', `claude mcp add --scope user --transport http foup ${props.url} --header "Authorization: ${auth}"`],
        codex: ['Thêm vào ~/.codex/config.toml:', `[mcp_servers.foup]\nurl = "${props.url}"\nhttp_headers = { "Authorization" = "${auth}" }`],
        cursor: ['Thêm vào ~/.cursor/mcp.json:', json({ mcpServers: { foup: { url: props.url, headers: { Authorization: auth } } } })],
        vscode: ['Chạy lệnh “MCP: Open User Configuration” rồi thêm:', json({ servers: { foup: { type: 'http', url: props.url, headers: { Authorization: auth } } } })],
    }[client.value];
});

const copied = ref('');
const copy = async (key, text) => {
    try {
        await navigator.clipboard.writeText(text);
        copied.value = key;
        toast('Đã sao chép');
        setTimeout(() => (copied.value = ''), 2000);
    } catch {
        prompt('Sao chép', text);
    }
};
</script>

<template>
    <Head title="Kết nối AI" />
    <header class="page-header"><h1 class="text-base">Kết nối AI</h1></header>
    <div class="page-grid">
        <div class="grid min-w-0 content-start gap-6">
        <div>
            <p class="max-w-prose">Cho Claude, Codex, Cursor và công cụ khác hỗ trợ MCP đọc, tạo và sửa việc trong FoUp thay bạn. Công cụ chỉ thấy những gì bạn thấy và không xoá được gì.</p>
            <p class="text-muted-foreground mt-2">{{ allowed.length ? `Workspace cho phép kết nối: ${allowed.join(', ')}.` : 'Chưa workspace nào của bạn cho phép kết nối. Chủ sở hữu hoặc quản trị bật trong Thành viên và cài đặt.' }}</p>
        </div>

        <section class="card p-5">
            <h2>Tạo mã truy cập</h2>
            <form class="mt-4 grid gap-4" @submit.prevent="create">
                <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_11rem]">
                    <Field v-model="form.name" label="Dùng cho" placeholder="Claude trên máy công ty" required maxlength="80" :error="form.errors.name" />
                    <div class="grid content-start gap-2"><span class="font-medium">Thời hạn</span><Picker v-model="form.days" label="Thời hạn" :options="expiry" /></div>
                </div>
                <SwitchField v-model="form.writes" label="Cho phép tạo và sửa" hint="Tắt đi thì công cụ chỉ đọc được." />
                <button class="btn btn-primary justify-self-start" :disabled="form.processing">Tạo mã</button>
            </form>
            <div v-if="token" role="status" class="border-primary/30 bg-primary/5 mt-4 rounded-lg border p-3">
                <p class="font-medium">Sao chép mã ngay, bạn sẽ không xem lại được.</p>
                <div class="mt-2 flex items-center gap-2">
                    <code class="min-w-0 flex-1 break-all">{{ token }}</code>
                    <button type="button" class="btn btn-outline btn-sm" @click="copy('token', token)"><component :is="copied === 'token' ? Check : Copy" />{{ copied === 'token' ? 'Đã sao chép' : 'Sao chép' }}</button>
                </div>
            </div>
        </section>

        <section v-if="tokens.length" class="card">
            <h2 class="border-b p-5">Mã đang có</h2>
            <ul class="divide-y">
                <li v-for="t in tokens" :key="t.id" class="flex flex-wrap items-center gap-x-3 gap-y-1 px-5 py-3">
                    <span class="min-w-40 flex-1">
                        <span class="block font-medium break-words">{{ t.name }}</span>
                        <span class="text-muted-foreground block text-xs">{{ t.last_used_at ? `Dùng lần cuối ${day(t.last_used_at)}` : 'Chưa dùng' }}, {{ t.expired ? 'đã hết hạn' : t.expires_at ? `hết hạn ${new Date(t.expires_at).toLocaleDateString('vi')}` : 'không hết hạn' }}</span>
                    </span>
                    <span class="badge">{{ t.writes ? 'Đọc và sửa' : 'Chỉ đọc' }}</span>
                    <button class="btn btn-danger btn-sm" :aria-label="`Thu hồi ${t.name}`" @click="revoke(t)">Thu hồi</button>
                </li>
            </ul>
        </section>
        </div>

        <div class="min-w-0">
        <section class="card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2>Thêm vào công cụ</h2>
                <Picker v-model="client" class="w-40" label="Công cụ" :options="Object.entries(clients).map(([value, label]) => ({ value, label }))" />
            </div>
            <div class="mt-4 flex min-h-8 items-center justify-between gap-3">
                <p>{{ guide[0] }}</p>
                <button class="btn btn-outline btn-sm" @click="copy('guide', guide[1])"><component :is="copied === 'guide' ? Check : Copy" />{{ copied === 'guide' ? 'Đã sao chép' : 'Sao chép' }}</button>
            </div>
            <pre tabindex="0" aria-label="Cấu hình" class="bg-muted mt-2 overflow-x-auto rounded-lg p-3 text-xs leading-relaxed">{{ guide[1] }}</pre>
            <p class="text-muted-foreground mt-2">{{ token ? 'Đoạn trên đã có sẵn mã vừa tạo. Đừng đưa nó vào git.' : 'Tạo mã ở trên để điền sẵn vào đây.' }}</p>
        </section>
        </div>
    </div>
</template>
