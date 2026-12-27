<script setup lang="ts">
import { SIGNATURE_HEIGHT, SIGNATURE_WIDTH, useSignaturePad } from '@/composables/useSignaturePad';

defineProps<{ label: string; error?: string }>();
const signature = defineModel<string>({ required: true });
const { signatureCanvas, startSignature, moveSignature, finishSignature, clearSignature } = useSignaturePad((data) => { signature.value = data; });
</script>

<template>
    <div class="pt-field">
        <p><b>{{ label }}</b></p>
        <p class="pt-help">Tulis di dalam kotak dengan jari atau tetikus.</p>
        <canvas
            ref="signatureCanvas" class="pt-signature" :width="SIGNATURE_WIDTH" :height="SIGNATURE_HEIGHT" role="img" :aria-label="`Kotak ${label.toLowerCase()}`"
            @pointerdown.prevent="startSignature" @pointermove="moveSignature" @pointerup="finishSignature" @pointercancel="finishSignature"
        ></canvas>
        <p v-if="error" class="pt-error" role="alert">{{ error }}</p>
        <button v-if="signature" class="pt-button pt-button-secondary pt-button-small" type="button" @click="clearSignature">Ulangi tanda tangan</button>
    </div>
</template>
