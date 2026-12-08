<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage<{ siteMenu: { title: string; href: string }[]; auth: { user: unknown } }>();
</script>

<template>
    <nav aria-label="Webseiten" class="flex flex-wrap items-center gap-x-5 gap-y-3 text-sm">
        <Link href="/" class="font-semibold">BPIT</Link>
        <Link v-for="item in page.props.siteMenu" :key="item.href" :href="item.href" class="underline-offset-4 hover:underline">{{ item.title }}</Link>
        <Link v-if="page.props.auth.user" href="/learn" class="ml-auto underline">Lernen</Link>
        <Link v-else href="/login" class="ml-auto underline">Anmelden</Link>
    </nav>
</template>
