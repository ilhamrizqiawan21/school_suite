<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '../../../layouts/AppLayout.vue';

defineProps<{
    title: string;
    description: string;
}>();
</script>

<template>
    <Head :title="title" />
    <AppLayout :title="title">
        <main class="view">
            <section class="hero-card">
                <div>
                    <p class="eyebrow">Situs Publik</p>
                    <h1>{{ title }}</h1>
                    <p>{{ description }}</p>
                </div>
            </section>

            <section class="panel">
                <div class="empty-state">
                    <h2>Segera hadir</h2>
                    <p>Halaman pengelolaan ini sedang disiapkan dan akan tersedia pada tahap berikutnya.</p>
                </div>
            </section>
        </main>
    </AppLayout>
</template>
