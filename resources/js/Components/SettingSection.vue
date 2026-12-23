<script setup>
/** Một mục cài đặt: tên và giải thích bên trái, ô chỉnh bên phải. */
defineProps({ title: String, hint: String, as: { type: String, default: 'section' } });
</script>

<template>
    <component :is="as" class="grid gap-x-12 gap-y-4 border-b py-8 last:border-b-0 lg:grid-cols-[18rem_minmax(0,1fr)]">
        <div>
            <h2>{{ title }}</h2>
            <p v-if="hint" class="text-muted-foreground mt-1">{{ hint }}</p>
        </div>
        <div class="grid min-w-0 max-w-3xl content-start gap-4"><slot /></div>
    </component>
</template>
