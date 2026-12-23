<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
/** Header của trang có nhiều tab, mỗi tab là một địa chỉ. */
defineProps({ title: String, label: String, tabs: Array });
const page = usePage();
const active = (href) => page.url.split('?')[0] === href;
</script>

<template>
    <Head :title="title" />
    <header class="page-header gap-6">
        <h1 class="shrink-0 text-base max-sm:sr-only">{{ title }}</h1>
        <nav v-if="tabs.length > 1" :aria-label="label" class="flex gap-5 overflow-x-auto overflow-y-hidden">
            <Link v-for="[href, name] in tabs" :key="href" :href="href" :aria-current="active(href) ? 'page' : null" class="relative flex h-14 shrink-0 items-center font-medium -outline-offset-2" :class="active(href) ? 'text-primary after:bg-primary after:absolute after:inset-x-0 after:bottom-0 after:h-0.5' : 'text-muted-foreground hover:text-foreground'">{{ name }}</Link>
        </nav>
    </header>
</template>
