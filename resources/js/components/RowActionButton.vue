<script setup lang="ts">
import AppButton from './AppButton.vue';
import type { ButtonIconName } from './ButtonIcon.vue';
withDefaults(defineProps<{
    action: 'view' | 'edit' | 'delete' | 'archive';
    href?: string;
    type?: 'button' | 'submit';
    icon?: ButtonIconName;
    label: string;
    ariaLabel?: string;
    title?: string;
    disabled?: boolean;
    iconOnly?: boolean;
}>(), {
    disabled: false,
    type: 'button',
    iconOnly: true,
});
</script>

<template>
    <AppButton
        :as="href ? 'link' : 'button'"
        :href="href"
        :type="type"
        class="row-action-button"
        :class="`row-action-button--${action}`"
        :aria-label="ariaLabel ?? label"
        :title="title ?? ariaLabel ?? label"
        :disabled="disabled"
        :variant="action === 'delete' ? 'danger' : action === 'archive' ? 'warning' : 'secondary'"
        :icon="icon ?? action"
        :icon-only="iconOnly"
        size="sm"
    >
        <span>{{ label }}</span>
    </AppButton>
</template>
