<script setup>
import { nextTick, ref } from 'vue';

/** Ô sửa tại chỗ trong danh sách. Bình thường chỉ là một nút; menu chỉ được dựng khi bấm, nên danh sách dài vẫn nhẹ. */
defineProps({ label: String, disabled: Boolean });
defineOptions({ inheritAttrs: false });
const editing = ref(false);
const button = ref();
const close = async () => {
    editing.value = false;
    await nextTick();
    if (document.activeElement === document.body) button.value?.focus();
};
</script>

<template>
    <div class="min-w-0" :class="$attrs.class">
        <slot v-if="editing" name="editor" :close="close" />
        <button
            v-else ref="button" type="button" :aria-label="label" :disabled aria-haspopup="true"
            class="enabled:hover:ring-border enabled:hover:bg-background flex h-8 max-w-full min-w-8 items-center gap-1.5 rounded-md px-2 text-left enabled:hover:ring-1 enabled:[&_.empty]:hover:opacity-100" @click="editing = true"
        ><slot /></button>
    </div>
</template>
