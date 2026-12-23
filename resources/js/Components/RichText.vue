<script setup>
import { Bold, Code, Heading1, Heading2, ImagePlus, Italic, Link as LinkIcon, List, ListOrdered, Minus, Quote, Strikethrough } from '@lucide/vue';
import { Extension, InputRule } from '@tiptap/core';
import Image from '@tiptap/extension-image';
import { Placeholder } from '@tiptap/extensions';
import { Markdown } from '@tiptap/markdown';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { Marked } from 'marked';
import { usePage } from '@inertiajs/vue3';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { toast, uploadFile } from '../lib';
import { tr } from '../i18n';

/**
 * Soạn thảo và hiển thị rich text (HTML). Phát `change` mỗi lần gõ và `save` khi rời ô nếu có sửa.
 * Khi chỉ xem cũng dựng qua Tiptap, nên không bao giờ chèn HTML thô vào trang.
 */
const props = defineProps({ html: String, editable: Boolean, label: String, placeholder: String, plain: Boolean, autofocus: Boolean, upload: String });
const emit = defineEmits(['change', 'save']);
const page = usePage().props;
let dirty = false;
const flush = () => {
    if (!dirty) return;
    dirty = false;
    emit('save', editor.value.getHTML());
};
const fullUrl = (url) => (/^(https?:|mailto:|tel:|\/files\/\d+$)/i.test(url) ? url : `https://${url}`);
const isUpload = (url) => /^\/files\/\d+$/.test(url);
const escapeHtml = (text) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;');
/**
 * Markdown sang HTML; Tiptap chỉ giữ thẻ nó hiểu, nên thứ chưa hỗ trợ được đổi sang dạng gần nhất để không mất chữ:
 * bảng thành khối mã, ảnh từ nơi khác thành liên kết, ô tích thành ☐/☑, tiêu đề cấp 4–6 thành cấp 3.
 */
const markdown = new Marked({
    walkTokens: (t) => t.type === 'heading' && (t.depth = Math.min(t.depth, 3)),
    renderer: {
        table: ({ raw }) => `<pre><code>${escapeHtml(raw.trim())}</code></pre>`,
        image: ({ href, text }) => isUpload(href) ? `<img src="${href}" alt="${escapeHtml(text).replace(/"/g, '&quot;')}">` : `<a href="${escapeHtml(href).replace(/"/g, '&quot;')}">${escapeHtml(text || href)}</a>`,
        checkbox: ({ checked }) => (checked ? '☑ ' : '☐ '),
        html: ({ text }) => escapeHtml(text),
    },
});
const fromMarkdown = (text) => markdown.parse(text);
const looksLikeMarkdown = (text) => /^ {0,3}(#{1,6} |[-*+] |\d+[.)] |> |```|(-{3,}|\*{3,})$)/m.test(text) || /\*\*[^*\n]+\*\*|~~[^~\n]+~~|`[^`\n]+`|\[[^\]\n]+\]\([^)\s]+\)/.test(text);
/** Gõ [chữ](địa chỉ) thành liên kết; các ký hiệu Markdown khác StarterKit đã nhận sẵn khi gõ. */
const LinkInput = Extension.create({
    name: 'markdownLinkInput',
    addInputRules: () => [new InputRule({
        find: /\[([^\]]+)\]\((\S+)\)$/,
        handler: ({ state, range, match }) => {
            const { schema, tr } = state;
            tr.replaceWith(range.from, range.to, schema.text(match[1], [schema.marks.link.create({ href: fullUrl(match[2]) })])).removeStoredMark(schema.marks.link);
        },
    })],
});

const editor = useEditor({
    content: props.html ?? '',
    editable: props.editable,
    autofocus: props.autofocus && 'start',
    extensions: [
        StarterKit.configure({ heading: { levels: [1, 2, 3] }, link: { openOnClick: !props.editable, defaultProtocol: 'https' } }),
        // Ảnh từ trang khác bị bỏ: chúng có thể mất, hoặc báo cho người lạ biết ai đang đọc.
        Image.extend({ parseHTML: () => [{ tag: 'img[src^="/files/"]' }] }),
        Markdown,
        LinkInput,
        Placeholder.configure({ placeholder: props.placeholder ?? '' }),
    ],
    editorProps: {
        // Để Esc đi tiếp ra ngoài và đóng popup, thay vì bị trình soạn thảo giữ lại.
        handleDOMEvents: { keydown: (_, e) => e.key === 'Escape' },
        // Dán chữ thuần có ký hiệu Markdown thì chuyển thành định dạng. VS Code kèm HTML tô màu mã, nên bỏ qua HTML đó.
        handlePaste: (_, e) => {
            const data = e.clipboardData;
            if (data?.files.length && props.upload) return addFiles(data.files), true;
            const text = data?.getData('text/plain') ?? '';
            const hasHtml = data?.types.includes('text/html') && !data.types.includes('vscode-editor-data');
            if (hasHtml || editor.value.isActive('codeBlock') || !looksLikeMarkdown(text)) return false;
            const { isEmpty, commands } = editor.value;
            return isEmpty ? commands.setContent(fromMarkdown(text)) : commands.insertContent(fromMarkdown(text));
        },
        handleDrop: (view, e) => {
            if (!e.dataTransfer?.files.length || !props.upload) return false;
            const at = view.posAtCoords({ left: e.clientX, top: e.clientY });
            if (at) editor.value.commands.setTextSelection(at.pos);
            addFiles(e.dataTransfer.files);
            return true;
        },
        attributes: props.editable ? { role: 'textbox', 'aria-multiline': 'true', 'aria-label': props.label } : {},
    },
    onUpdate: ({ editor }) => {
        dirty = true;
        emit('change', editor.getHTML());
    },
    onBlur: flush,
});
onBeforeUnmount(flush);
/** Mã Markdown đang sửa; null là đang xem dạng định dạng. Editor vẫn là bản gốc và được cập nhật theo từng lần gõ. */
const source = ref(null);
// Nhận bản mới từ server khi người dùng không gõ dở.
watch(() => props.html, (html) => {
    if (dirty || !editor.value || editor.value.isFocused) return;
    editor.value.commands.setContent(html ?? '', { emitUpdate: false });
    if (source.value !== null) source.value = editor.value.getMarkdown();
});

const uploading = ref(0);
const addFiles = async (files) => {
    for (const file of [...files]) {
        uploading.value++;
        try {
            const { url, name, image } = await uploadFile(props.upload, file, page.maxUpload);
            if (editor.value.isDestroyed) return;
            editor.value.commands.insertContent(image
                // Đoạn trống theo sau để con trỏ rời khỏi ảnh; không thì chữ gõ tiếp sẽ thay mất ảnh đang được chọn.
                ? [{ type: 'image', attrs: { src: url, alt: name } }, { type: 'paragraph' }]
                : [{ type: 'text', text: name, marks: [{ type: 'link', attrs: { href: url } }] }, { type: 'text', text: ' ' }]);
        } catch (e) {
            toast(e.message, 'error');
        } finally {
            uploading.value--;
        }
    }
};
const chain = () => editor.value.chain().focus();
const tools = [
    [Bold, tr('Đậm'), 'bold', () => chain().toggleBold().run()],
    [Italic, tr('Nghiêng'), 'italic', () => chain().toggleItalic().run()],
    [Strikethrough, tr('Gạch ngang'), 'strike', () => chain().toggleStrike().run()],
    [Heading1, tr('Tiêu đề lớn'), ['heading', { level: 1 }], () => chain().toggleHeading({ level: 1 }).run()],
    [Heading2, tr('Tiêu đề nhỏ'), ['heading', { level: 2 }], () => chain().toggleHeading({ level: 2 }).run()],
    [List, tr('Danh sách'), 'bulletList', () => chain().toggleBulletList().run()],
    [ListOrdered, tr('Danh sách số'), 'orderedList', () => chain().toggleOrderedList().run()],
    [Quote, tr('Trích dẫn'), 'blockquote', () => chain().toggleBlockquote().run()],
    [Code, tr('Khối mã'), 'codeBlock', () => chain().toggleCodeBlock().run()],
    [Minus, tr('Đường kẻ'), null, () => chain().setHorizontalRule().run()],
].map(([icon, label, active, run]) => ({ icon, label, active: active && [active].flat(), run }));

const toggleSource = () => {
    linking.value = false;
    source.value = source.value === null ? editor.value.getMarkdown() : null;
    flush();
};
const editSource = (text) => {
    source.value = text;
    editor.value.commands.setContent(fromMarkdown(text));
};

const linking = ref(false);
const href = ref('');
const linkInput = ref();
const openLink = async () => {
    href.value = editor.value.getAttributes('link').href ?? '';
    linking.value = !linking.value;
    await nextTick();
    linkInput.value?.focus();
};
const applyLink = () => {
    const url = href.value.trim();
    linking.value = false;
    if (!url) return chain().extendMarkRange('link').unsetLink().run();
    const full = fullUrl(url);
    if (editor.value.state.selection.empty && !editor.value.isActive('link')) chain().insertContent({ type: 'text', text: url, marks: [{ type: 'link', attrs: { href: full } }] }).run();
    else chain().extendMarkRange('link').setLink({ href: full }).run();
};
</script>

<template>
    <div :class="editable && !plain && 'focus-within:border-ring focus-within:ring-ring/30 rounded-lg border transition-[border-color,box-shadow] focus-within:ring-3'">
        <!-- mousedown.prevent: bấm nút không làm mất vùng đang chọn. -->
        <div v-if="editable && editor" role="toolbar" :aria-label="$t('Định dạng')" class="flex flex-wrap gap-0.5 border-b p-1" :class="plain && 'bg-background sticky top-26 z-[5] -mx-1 mb-4 sm:top-28 lg:top-14'" @mousedown.prevent>
            <button v-for="t in tools" :key="t.label" type="button" class="rt-tool" :class="{ 'is-active': t.active && editor.isActive(...t.active) }" :aria-pressed="t.active ? editor.isActive(...t.active) : null" :aria-label="t.label" :title="t.label" :disabled="source !== null" @click="t.run"><component :is="t.icon" /></button>
            <button type="button" class="rt-tool" :class="{ 'is-active': editor.isActive('link') }" :aria-label="$t('Liên kết')" :title="$t('Liên kết')" :aria-expanded="linking" :disabled="source !== null" @click="openLink"><LinkIcon /></button>
            <label v-if="upload" class="rt-tool cursor-pointer" :title="$t('Chèn ảnh hoặc tệp')" @mousedown.stop><ImagePlus /><input type="file" multiple class="sr-only" :aria-label="$t('Chèn ảnh hoặc tệp')" :disabled="source !== null" @change="addFiles($event.target.files); $event.target.value = ''" /></label>
            <span v-if="uploading" role="status" class="text-muted-foreground self-center px-1 text-xs">{{ $t('Đang tải lên…') }}</span>
            <button type="button" class="rt-tool ml-auto w-auto! px-2 text-xs font-medium" :class="{ 'is-active': source !== null }" :aria-pressed="source !== null" :title="$t('Xem và sửa bằng mã Markdown')" @click="toggleSource">Markdown</button>
        </div>
        <div v-if="linking" class="flex gap-2 border-b p-2">
            <input ref="linkInput" v-model="href" :aria-label="$t('Địa chỉ liên kết')" placeholder="https://" class="field h-8" @keydown.enter.prevent="applyLink" @keydown.esc.stop.prevent="linking = false" />
            <button type="button" class="btn btn-outline btn-sm" @click="applyLink">{{ href.trim() ? $t('Gắn') : $t('Bỏ liên kết') }}</button>
        </div>
        <textarea
            v-if="source !== null" :value="source" :aria-label="$t(':label dạng Markdown', { label })" :placeholder="$t('# Tiêu đề, **đậm**, - danh sách')" spellcheck="false"
            class="field-sizing-content block min-h-28 w-full resize-none bg-transparent font-mono text-[0.8125rem] leading-relaxed outline-none" :class="!plain && 'px-3 py-2.5'"
            @input="editSource($event.target.value)" @blur="flush"
        />
        <EditorContent v-show="source === null" :editor="editor" class="rich" :class="editable && !plain && 'min-h-28 px-3 py-2.5'" />
    </div>
</template>
