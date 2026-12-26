<script setup lang="ts">
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import HomeSheet from './HomeSheet.vue';
import type { Announcement } from './roleHome';

const VISIBLE = 3;
withDefaults(defineProps<{ items: Announcement[]; href?: string }>(), { href: '/komunikasi' });
</script>

<template>
    <HomeSheet title="Pengumuman">
        <template #link><Link :href="href" class="home-link">Lihat semua</Link></template>
        <ul v-if="items.length" class="home-rows">
            <li v-for="item in items.slice(0, VISIBLE)" :key="item.id" class="news-row">
                <strong>{{ item.title }}</strong>
                <span>{{ item.author_name ?? 'Sekolah' }}, {{ formatDate(item.published_at) }}</span>
            </li>
        </ul>
        <p v-else class="home-empty">Belum ada pengumuman.</p>
    </HomeSheet>
</template>

<style scoped>
.news-row { display: grid; gap: 2px; padding: 12px 16px; overflow-wrap: anywhere; }
.news-row strong { font-weight: var(--weight-semibold); }
.news-row span { color: var(--ink-soft); font-size: var(--type-meta); }
</style>
