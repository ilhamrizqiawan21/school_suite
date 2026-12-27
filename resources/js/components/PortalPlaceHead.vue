<script setup lang="ts">
import mapShapes from '../../svg/school-map-shapes.svg?raw';

/** Kepala halaman dalam tema portal untuk halaman Vue. Padanan Blade: public/portal/page.blade.php. */
defineProps<{ title: string; tabs: Record<string, { href: string; current: boolean }>; mapView: string }>();
</script>

<template>
    <header class="pt-place-head">
        <div class="pt-wrap">
            <h1>{{ title }}</h1>
            <nav aria-label="Halaman terkait">
                <ul class="pt-tabs">
                    <li v-for="(tab, label) in tabs" :key="label">
                        <a :href="tab.href" :aria-current="tab.current ? 'page' : undefined">{{ label }}</a>
                    </li>
                </ul>
            </nav>
        </div>
        <!-- Isi peta adalah berkas statis milik aplikasi, bukan masukan pengguna. -->
        <svg class="pt-map-art" :viewBox="mapView" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false" v-html="mapShapes"></svg>
    </header>
</template>
