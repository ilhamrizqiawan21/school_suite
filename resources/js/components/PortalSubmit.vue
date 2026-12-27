<script setup lang="ts">
defineProps<{ label: string; busy: boolean; problems: string[] }>();
</script>

<template>
    <div v-if="problems.length" class="pt-problem" role="alert">
        <p>Belum terkirim.</p>
        <ul><li v-for="problem in problems" :key="problem">{{ problem }}</li></ul>
    </div>
    <p class="pt-actions"><button class="pt-button" type="submit" :disabled="busy">{{ busy ? 'Mengirim…' : label }}</button><slot /></p>
</template>
