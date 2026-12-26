<script setup lang="ts">
import { useId } from 'vue';

defineProps<{ title: string; note?: string }>();
const titleId = useId();
</script>

<template>
    <section class="home-sheet" :aria-labelledby="titleId">
        <header>
            <h2 :id="titleId">{{ title }}</h2>
            <slot name="link"><span v-if="note">{{ note }}</span></slot>
        </header>
        <slot />
    </section>
</template>
