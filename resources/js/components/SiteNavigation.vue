<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';

import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { ChevronDown } from '@lucide/vue';
import type { NavItem } from '@/types';

const page = usePage<{ siteMenu: NavItem[]; auth: { user: unknown } }>();
</script>

<template>
    <nav aria-label="Webseiten" class="flex flex-wrap items-center gap-x-5 gap-y-3 text-sm">
        <Link href="/" class="font-semibold">BPIT</Link>
        <template v-for="item in page.props.siteMenu" :key="String(item.href)">
            <DropdownMenu v-if="item.children?.length">
                <DropdownMenuTrigger class="inline-flex items-center gap-1">
                    {{ item.title }} <ChevronDown class="size-4" aria-hidden="true" />
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start">
                    <DropdownMenuItem v-for="child in item.children" :key="String(child.href)" as-child>
                        <Link :href="child.href">{{ child.title }}</Link>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            <Link v-else :href="item.href" class="underline-offset-4 hover:underline">{{ item.title }}</Link>
        </template>
        <Link v-if="page.props.auth.user" href="/learn" class="ml-auto underline">Lernen</Link>
        <Link v-else href="/login" class="ml-auto underline">Anmelden</Link>
    </nav>
</template>
