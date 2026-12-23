<script setup>
import { Link, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import { Check, Menu, X } from '@lucide/vue';
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle, DropdownMenuContent, DropdownMenuItem, DropdownMenuPortal, DropdownMenuRadioGroup, DropdownMenuRadioItem, DropdownMenuRoot, DropdownMenuSeparator, DropdownMenuTrigger } from 'reka-ui';
import { computed, onUnmounted, ref, watch } from 'vue';
import { ask, inboxText, quiet, toast } from '../lib';
import { setTheme, theme, THEMES } from '../theme';
import Avatar from './Avatar.vue';
import Brand from './Brand.vue';
import ConfirmDialog from './ConfirmDialog.vue';
import Field from './Field.vue';
import FolderDialog from './FolderDialog.vue';
import FolderIcon from './FolderIcon.vue';
import Icon from './Icon.vue';
import Inbox from './Inbox.vue';
import Picker from './Picker.vue';
import PrivateSwitch from './PrivateSwitch.vue';
import SearchDialog from './SearchDialog.vue';
import SidebarProject from './SidebarProject.vue';
import WorkspaceIcon from './WorkspaceIcon.vue';
import { tr } from '../i18n';

const page = usePage();
const ws = computed(() => page.props.workspace);
const canManage = computed(() => ['owner', 'admin'].includes(ws.value?.role));
const menuOpen = ref(false);
const off = router.on('navigate', () => (menuOpen.value = false));
onUnmounted(off);
watch(() => page.props.errors?.session, (message) => message && toast(message, 'error'), { immediate: true });

// ponytail: hỏi lại mỗi phút là đủ cho hộp thư; cần tức thì thì chuyển sang websocket.
usePoll(60_000, { only: ['invites', 'inbox'], ...quiet });
watch(() => page.props.invites, (now, before) => {
    const fresh = now.find((i) => !before.some((b) => b.token === i.token));
    if (fresh) toast(tr('Bạn được mời vào :name', { name: fresh.workspace.name }));
});
watch(() => page.props.inbox?.items, (now, before) => {
    const fresh = now?.[0];
    if (fresh?.unread && before && fresh.id > (before[0]?.id ?? 0)) toast(`${fresh.actor?.name ?? tr('Ai đó')} ${inboxText(fresh)}: ${fresh.title}`);
});

const searching = ref(false);
const resend = () => router.post('/email/verify', {}, { preserveScroll: true, preserveState: true, onError: (e) => toast(Object.values(e)[0], 'error') });

const creating = ref(false);
const form = useForm({ name: '', key: '', is_private: false, folder_id: null });
const suggestKey = () => {
    if (form.key) return;
    form.key = form.name.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd')
        .split(/\s+/).map((w) => w.replace(/[^a-z0-9]/gi, '')[0] ?? '').join('').slice(0, 6).toUpperCase();
};
const createProject = () =>
    form.post(`/w/${ws.value.slug}/projects`, { onSuccess: () => { creating.value = false; form.reset(); } });

const newProject = (folderId = null) => {
    form.folder_id = folderId;
    creating.value = true;
};
const folderOptions = computed(() => [{ value: 0, label: tr('Không có thư mục') }, ...ws.value.folders.map((f) => ({ value: f.id, label: f.name }))]);

const folder = ref(null);
const projectUrl = (p) => `/w/${ws.value.slug}/p/${p.key}`;
const inFolder = (id) => ws.value.projects.filter((p) => p.folder_id === id);
// Khoá hiện một lần ở thư mục khi mọi dự án bên trong đều riêng tư.
const isPrivate = (id) => inFolder(id).length > 0 && inFolder(id).every((p) => p.is_private);
const closed = ref(JSON.parse(localStorage.getItem('closedFolders') ?? '[]'));
const remember = (id, open) => {
    closed.value = open ? closed.value.filter((x) => x !== id) : [...new Set([...closed.value, id])];
    localStorage.setItem('closedFolders', JSON.stringify(closed.value));
};
const removeFolder = async (f) =>
    (await ask(tr('Xoá thư mục “:name”?', { name: f.name }), inFolder(f.id).length
        ? tr(':count dự án bên trong cũng vào thùng rác, khôi phục được trong 30 ngày. Muốn giữ dự án nào, hãy đưa nó ra khỏi thư mục trước.', { count: inFolder(f.id).length })
        : tr('Thư mục đang trống.'), tr('Xoá thư mục'))) && router.delete(`/w/${ws.value.slug}/folders/${f.id}`, { preserveScroll: true });

const nav = (href, exact = false) => {
    const url = page.url.split('?')[0];
    const active = url === href || (!exact && url.startsWith(`${href}/`));
    return ['relative flex h-8 items-center gap-2 rounded-md px-2 text-[0.8125rem] font-medium pointer-coarse:h-11 [&_svg]:size-4 [&_svg]:shrink-0', active ? 'bg-primary/8 text-primary' : 'text-muted-foreground hover:bg-muted hover:text-foreground'];
};
</script>

<template>
    <div class="lg:bg-sidebar lg:grid lg:h-dvh lg:grid-cols-[var(--sidebar)_minmax(0,1fr)] lg:grid-rows-[minmax(0,1fr)] lg:py-2 lg:pr-2">
        <div class="bg-background sticky top-0 z-20 flex h-14 items-center justify-between border-b px-4 lg:hidden">
            <Brand />
            <Inbox class="ml-auto" />
            <button class="btn btn-ghost btn-icon" :aria-label="menuOpen ? $t('Đóng menu') : $t('Mở menu')" :aria-expanded="menuOpen" aria-controls="sidebar" @click="menuOpen = !menuOpen">
                <X v-if="menuOpen" /><Menu v-else />
            </button>
        </div>

        <aside
            id="sidebar" :class="menuOpen ? 'flex' : 'hidden'"
            class="bg-sidebar flex-col gap-3 p-2.5 *:shrink-0 max-lg:fixed max-lg:inset-x-0 max-lg:top-14 max-lg:bottom-0 max-lg:z-20 max-lg:overflow-y-auto lg:flex lg:overflow-y-auto lg:py-1"
        >
            <div class="hidden h-9 items-center pl-2 lg:flex"><Brand class="gap-2! text-base! [&_img]:size-6" /></div>
            <DropdownMenuRoot>
                <DropdownMenuTrigger class="hover:bg-muted/60 data-[state=open]:bg-muted/60 flex h-9 items-center gap-2 rounded-md px-1.5 text-left pointer-coarse:h-11" :aria-label="$t('Đổi workspace')">
                    <WorkspaceIcon v-if="ws" :workspace="ws" class="size-6!" />
                    <span class="min-w-0 flex-1 truncate font-semibold">{{ ws?.name ?? $t('Chọn workspace') }}</span>
                    <Icon name="down" class="text-muted-foreground size-3.5 shrink-0" />
                </DropdownMenuTrigger>
                <DropdownMenuPortal>
                    <DropdownMenuContent align="start" :side-offset="4" class="menu w-55">
                        <DropdownMenuItem v-for="w in page.props.workspaces" :key="w.slug" as-child class="menu-item">
                            <Link :href="`/w/${w.slug}`"><WorkspaceIcon :workspace="w" class="size-6!" /><span class="flex-1 truncate">{{ w.name }}</span><Check v-if="w.slug === ws?.slug" /></Link>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator v-if="page.props.workspaces.length" class="bg-border -mx-1 my-1 h-px" />
                        <DropdownMenuItem as-child class="menu-item"><Link href="/workspaces/new"><Icon name="add" />{{ $t('Tạo workspace') }}</Link></DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenuPortal>
            </DropdownMenuRoot>

            <nav v-if="ws" aria-label="Workspace" class="grid grid-cols-1 gap-0.5">
                <button type="button" :class="nav('#')" @click="menuOpen = false; searching = true"><Icon name="search" />{{ $t('Tìm kiếm') }}<kbd class="text-muted-foreground ml-auto font-sans text-xs font-normal opacity-70 pointer-coarse:hidden">Ctrl K</kbd></button>
                <Link :href="`/w/${ws.slug}`" :class="nav(`/w/${ws.slug}`, true)"><Icon name="tasks" />{{ $t('Việc của tôi') }}</Link>
                <Link :href="`/w/${ws.slug}/settings`" :class="nav(page.url.split('?')[0] === `/w/${ws.slug}/clickup` ? page.url : `/w/${ws.slug}/settings`)"><Icon name="settings" />{{ ['owner', 'admin'].includes(ws.role) ? $t('Thành viên và cài đặt') : $t('Thành viên', { count: 2 }) }}</Link>
                <Link :href="`/w/${ws.slug}/trash`" :class="nav(`/w/${ws.slug}/trash`)"><Icon name="trash" />{{ $t('Thùng rác') }}</Link>
            </nav>

            <nav v-if="ws" :aria-label="$t('Dự án', { count: 2 })">
                <div class="flex h-7 items-center justify-between pl-2">
                    <h2 class="text-muted-foreground text-xs font-medium">{{ $t('Dự án', { count: 2 }) }}</h2>
                    <DropdownMenuRoot v-if="canManage">
                        <DropdownMenuTrigger class="btn btn-ghost btn-sm btn-icon" :aria-label="$t('Tạo dự án hoặc thư mục')" :title="$t('Tạo mới')"><Icon name="add" /></DropdownMenuTrigger>
                        <DropdownMenuPortal>
                            <DropdownMenuContent align="end" :side-offset="4" class="menu" @close-auto-focus="$event.preventDefault()">
                                <DropdownMenuItem class="menu-item" @select="newProject()"><Icon name="project" />{{ $t('Tạo dự án') }}</DropdownMenuItem>
                                <DropdownMenuItem class="menu-item" @select="folder = {}"><Icon name="folderAdd" />{{ $t('Tạo thư mục') }}</DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenuPortal>
                    </DropdownMenuRoot>
                </div>
                <ul class="grid grid-cols-1 gap-0.5">
                    <li v-for="f in ws.folders" :key="`f${f.id}`" class="group/folder relative">
                        <details :open="!closed.includes(f.id)" @toggle="remember(f.id, $event.target.open)">
                            <summary class="text-muted-foreground hover:bg-muted hover:text-foreground flex h-8 cursor-pointer list-none items-center gap-2 rounded-md px-2 text-[0.8125rem] font-medium pointer-coarse:h-11 [&::-webkit-details-marker]:hidden" :class="canManage && 'group-focus-within/folder:pr-16 group-hover/folder:pr-16 pointer-coarse:pr-20'">
                                <!-- Rê chuột thì ô chữ đổi thành mũi tên đóng/mở. -->
                                <FolderIcon :folder="f" class="size-4.5 text-[0.625rem] group-hover/folder:hidden" />
                                <span class="hidden size-4.5 shrink-0 place-items-center group-hover/folder:grid"><Icon name="right" class="folder-arrow size-3" /></span>
                                <span class="truncate" :title="f.name">{{ f.name }}</span>
                                <template v-if="isPrivate(f.id)"><Icon name="lock" class="size-3.5 shrink-0 opacity-50" /><span class="sr-only">{{ $t('Riêng tư') }}</span></template>
                            </summary>
                            <ul class="mt-0.5 ml-4 grid grid-cols-1 gap-0.5 border-l pl-1.5">
                                <li v-for="p in inFolder(f.id)" :key="p.id"><SidebarProject :project="p" :href="projectUrl(p)" :link-class="nav(projectUrl(p))" :hide-lock="isPrivate(f.id)" /></li>
                                <li v-if="!inFolder(f.id).length" class="text-muted-foreground px-2.5 py-1.5 text-xs">{{ $t('Chưa có dự án') }}</li>
                            </ul>
                        </details>
                        <button v-if="canManage" class="text-muted-foreground hover:text-foreground absolute top-0.5 right-0.5 flex size-7 items-center justify-center rounded-md opacity-0 group-focus-within/folder:opacity-100 group-hover/folder:opacity-100 pointer-coarse:top-1.5 pointer-coarse:size-8 pointer-coarse:opacity-100" :aria-label="$t('Tạo dự án trong :name', { name: f.name })" :title="$t('Tạo dự án')" @click="newProject(f.id)"><Icon name="add" class="size-4" /></button>
                        <DropdownMenuRoot v-if="canManage">
                            <DropdownMenuTrigger class="text-muted-foreground hover:text-foreground absolute top-0.5 right-7 flex size-7 items-center justify-center rounded-md opacity-0 group-focus-within/folder:opacity-100 group-hover/folder:opacity-100 data-[state=open]:opacity-100 pointer-coarse:top-1.5 pointer-coarse:right-9 pointer-coarse:size-8 pointer-coarse:opacity-100" :aria-label="$t('Tuỳ chọn thư mục :name', { name: f.name })"><Icon name="more" class="size-4" /></DropdownMenuTrigger>
                            <DropdownMenuPortal>
                                <DropdownMenuContent align="start" :side-offset="4" class="menu" @close-auto-focus="$event.preventDefault()">
                                    <DropdownMenuItem class="menu-item" @select="folder = f"><Icon name="edit" />{{ $t('Sửa tên, icon và dự án') }}</DropdownMenuItem>
                                    <DropdownMenuItem class="menu-item text-destructive" @select="removeFolder(f)"><Icon name="trash" />{{ $t('Xoá thư mục') }}</DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenuPortal>
                        </DropdownMenuRoot>
                    </li>
                    <li v-for="p in inFolder(null)" :key="p.id"><SidebarProject :project="p" :href="projectUrl(p)" :link-class="nav(projectUrl(p))" /></li>
                </ul>
                <p v-if="!ws.projects.length" class="text-muted-foreground px-2">
                    {{ canManage ? $t('Tạo dự án đầu tiên để bắt đầu giao việc.') : $t('Bạn chưa được thêm vào dự án nào.') }}
                </p>
            </nav>

            <DropdownMenuRoot>
                <DropdownMenuTrigger class="hover:bg-muted/60 mt-auto flex h-10 items-center gap-2 rounded-md px-1.5 text-left pointer-coarse:h-12" :class="/^\/(account|admin)/.test(page.url) && 'bg-primary/8 text-primary'" :aria-label="$t('Tài khoản')">
                    <Avatar :user="page.props.user" class="size-6!" />
                    <span class="min-w-0 flex-1 truncate text-[0.8125rem] font-medium" :title="page.props.user.email">{{ page.props.user.name }}</span>
                    <Icon name="down" class="text-muted-foreground size-3.5 shrink-0" />
                </DropdownMenuTrigger>
                <DropdownMenuPortal>
                    <DropdownMenuContent align="start" side="top" :side-offset="4" class="menu w-55">
                        <DropdownMenuItem as-child class="menu-item"><Link href="/account"><Icon name="user" />{{ $t('Tài khoản') }}</Link></DropdownMenuItem>
                        <DropdownMenuItem as-child class="menu-item"><Link href="/account/mcp"><Icon name="connect" />{{ $t('Kết nối AI') }}</Link></DropdownMenuItem>
                        <DropdownMenuItem v-if="page.props.user.is_admin" as-child class="menu-item"><Link href="/admin"><Icon name="shield" />{{ $t('Quản trị hệ thống') }}</Link></DropdownMenuItem>
                        <DropdownMenuSeparator class="bg-border -mx-1 my-1 h-px" />
                        <DropdownMenuRadioGroup :model-value="theme" :aria-label="$t('Giao diện')" class="bg-muted my-1 grid grid-cols-3 rounded-lg p-0.75" @update:model-value="setTheme">
                            <DropdownMenuRadioItem
                                v-for="t in THEMES" :key="t.key" :value="t.key" :aria-label="t.label" :title="t.label"
                                class="text-muted-foreground data-highlighted:text-foreground data-[state=checked]:bg-popover data-[state=checked]:text-primary grid h-7.5 cursor-pointer place-items-center rounded-md outline-none data-highlighted:ring-2 data-highlighted:ring-ring/40 pointer-coarse:h-10" @select.prevent
                            ><component :is="t.icon" class="size-4" aria-hidden="true" /></DropdownMenuRadioItem>
                        </DropdownMenuRadioGroup>
                        <DropdownMenuSeparator class="bg-border -mx-1 my-1 h-px" />
                        <DropdownMenuItem class="menu-item" @select="router.post('/logout')"><Icon name="logout" />{{ $t('Đăng xuất') }}</DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenuPortal>
            </DropdownMenuRoot>
        </aside>

        <!-- Từ cỡ lg khung này tự cuộn; scroll-region để Inertia đưa về đầu khi chuyển trang. -->
        <main scroll-region class="bg-background min-w-0 lg:overflow-y-auto lg:rounded-xl lg:border">
            <p v-if="page.props.mail && !page.props.user.verified" class="bg-warning/10 flex flex-wrap items-center gap-x-3 gap-y-1 px-4 py-2 pr-16 md:px-6"><span>{{ $t('Xác minh :email để nhận lời mời ngay trong FoUp.', { email: page.props.user.email }) }}</span><button class="text-primary font-medium hover:underline" @click="resend">{{ $t('Gửi lại thư') }}</button></p>
            <slot />
        </main>

        <!-- Một chỗ duy nhất cho mọi trang: nằm đè lên góc phải của header đang ghim. -->
        <Inbox class="max-lg:hidden! fixed! top-4.5 right-6 z-20" />

        <ConfirmDialog />
        <SearchDialog v-if="ws" v-model="searching" :slug="ws.slug" />
        <FolderDialog v-if="canManage" v-model="folder" :workspace="ws" />
        <DialogRoot v-model:open="creating">
            <DialogPortal>
                <DialogOverlay class="overlay" />
                <DialogContent class="dialog">
                    <DialogTitle class="text-base font-semibold">{{ $t('Tạo dự án') }}</DialogTitle>
                    <DialogDescription class="text-muted-foreground mt-1">{{ $t('Mỗi dự án có danh sách việc và người tham gia riêng.') }}</DialogDescription>
                    <form class="mt-5 grid gap-4" @submit.prevent="createProject">
                        <Field v-model="form.name" :label="$t('Tên dự án')" :placeholder="$t('Trang bán hàng')" required maxlength="80" :error="form.errors.name" @blur="suggestKey" />
                        <Field v-model="form.key" :label="$t('Mã')" placeholder="WEB" required maxlength="6" class="uppercase" :error="form.errors.key" :hint="$t('Đứng trước số của mỗi việc, ví dụ WEB-12. Không đổi được về sau.')" />
                        <div v-if="ws?.folders.length" class="grid gap-2">
                            <span class="font-medium">{{ $t('Thư mục') }}</span>
                            <Picker :label="$t('Thư mục')" :options="folderOptions" :model-value="form.folder_id ?? 0" @update:model-value="form.folder_id = $event || null" />
                        </div>
                        <PrivateSwitch v-model="form.is_private" />
                        <div class="flex justify-end gap-2">
                            <DialogClose type="button" class="btn btn-outline">{{ $t('Huỷ') }}</DialogClose>
                            <button class="btn btn-primary" :disabled="form.processing">{{ $t('Tạo dự án') }}</button>
                        </div>
                    </form>
                </DialogContent>
            </DialogPortal>
        </DialogRoot>
    </div>
</template>
