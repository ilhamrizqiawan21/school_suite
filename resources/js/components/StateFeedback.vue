<script setup lang="ts">
import AppButton from './AppButton.vue';

const props = withDefaults(defineProps<{
    state: 'loading' | 'empty' | 'filtered-empty' | 'error' | 'permission' | 'offline';
    title?: string;
    description?: string;
    retryLabel?: string;
    actionLabel?: string;
}>(), {
    title: undefined,
    description: undefined,
    retryLabel: 'Coba lagi',
    actionLabel: undefined,
});

const emit = defineEmits<{
    retry: [];
    action: [];
}>();
</script>

<template>
    <div
        class="ss-state-feedback"
        :class="`ss-state-feedback--${state}`"
        :role="state === 'error' ? 'alert' : 'status'"
        aria-live="polite"
        :aria-busy="state === 'loading'"
    >
        <template v-if="state === 'loading'">
            <div class="ss-state-feedback__skeleton" aria-hidden="true">
                <span class="ss-skeleton-line ss-skeleton-line--title" />
                <span class="ss-skeleton-line" />
                <span class="ss-skeleton-line ss-skeleton-line--short" />
            </div>
            <p class="ss-state-feedback__desc">{{ title || 'Memuat data…' }}</p>
        </template>

        <template v-else-if="state === 'empty' || state === 'filtered-empty'">
            <div class="ss-state-feedback__icon" aria-hidden="true">
                <svg v-if="state === 'filtered-empty'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <circle cx="11" cy="11" r="7" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="m20 20-3.5-3.5" />
                </svg>
                <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v6m16 0v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-4m16 0h-4l-2 2h-4l-2-2H4" />
                </svg>
            </div>
            <h3 class="ss-state-feedback__title">
                {{ title || (state === 'filtered-empty' ? 'Tidak ada hasil yang cocok' : 'Belum ada data') }}
            </h3>
            <p class="ss-state-feedback__desc">
                {{
                    description ||
                    (state === 'filtered-empty'
                        ? 'Tidak ada data yang sesuai dengan filter atau pencarian saat ini.'
                        : 'Belum ada data yang tercatat pada bagian ini.')
                }}
            </p>
            <div v-if="$slots.actions || actionLabel" class="ss-state-feedback__actions">
                <slot name="actions">
                    <AppButton v-if="actionLabel" variant="secondary" size="md" type="button" @click="emit('action')">
                        {{ actionLabel }}
                    </AppButton>
                </slot>
            </div>
        </template>

        <template v-else-if="state === 'permission' || state === 'offline'">
            <div class="ss-state-feedback__icon" aria-hidden="true">
                <svg v-if="state === 'permission'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <rect x="4" y="11" width="16" height="9" rx="2" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 11V7a4 4 0 1 1 8 0v4" />
                </svg>
                <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 8.82a15 15 0 0 1 20 0M5 12.86a10 10 0 0 1 14 0M8.5 16.43a5 5 0 0 1 7 0M12 20h.01" />
                </svg>
            </div>
            <h3 class="ss-state-feedback__title">{{ title || (state === 'permission' ? 'Akses tidak diizinkan' : 'Koneksi terputus') }}</h3>
            <p class="ss-state-feedback__desc">
                {{
                    description ||
                    (state === 'permission'
                        ? 'Anda tidak memiliki izin untuk membuka bagian ini. Hubungi administrator sekolah.'
                        : 'Periksa koneksi internet Anda, lalu coba kembali.')
                }}
            </p>
            <div v-if="$slots.actions || actionLabel" class="ss-state-feedback__actions">
                <slot name="actions">
                    <AppButton v-if="actionLabel" variant="secondary" size="md" type="button" @click="emit('action')">
                        {{ actionLabel }}
                    </AppButton>
                </slot>
            </div>
        </template>

        <template v-else>
            <div class="ss-state-feedback__icon ss-state-feedback__icon--error" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                </svg>
            </div>
            <h3 class="ss-state-feedback__title">{{ title || 'Gagal memuat data' }}</h3>
            <p class="ss-state-feedback__desc">{{ description || 'Terjadi kendala saat mengambil data. Silakan coba kembali.' }}</p>
            <div class="ss-state-feedback__actions">
                <AppButton variant="secondary" size="md" type="button" @click="emit('retry')">
                    {{ retryLabel }}
                </AppButton>
                <slot name="actions" />
            </div>
        </template>
    </div>
</template>

<style scoped>
.ss-state-feedback {
    display: grid;
    justify-items: center;
    gap: 8px;
    padding: 28px 20px;
    text-align: center;
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: var(--admin-radius, 8px);
}

.ss-state-feedback--error {
    background: var(--red-soft);
    border-color: var(--delete-line);
}

.ss-state-feedback--offline {
    border-color: var(--gold);
    background: var(--gold-soft);
}

.ss-state-feedback--error .ss-state-feedback__title {
    color: var(--red);
}

.ss-state-feedback--loading .ss-skeleton-line {
    animation: state-pulse 1.4s ease-in-out infinite alternate;
}

@keyframes state-pulse {
    to {
        opacity: .45;
    }
}

@media (prefers-reduced-motion: reduce) {
    .ss-state-feedback--loading .ss-skeleton-line {
        animation: none;
    }
}

.ss-state-feedback__icon {
    display: grid;
    place-items: center;
    width: 24px;
    height: 24px;
    color: var(--ink-soft);
}

.ss-state-feedback__icon svg {
    width: 24px;
    height: 24px;
}

.ss-state-feedback__icon--error {
    color: var(--red);
}

.ss-state-feedback__title {
    margin: 0;
    color: var(--ink);
    font-size: var(--type-md);
    font-weight: var(--weight-semibold);
}

.ss-state-feedback__desc {
    max-width: 46ch;
    margin: 0;
    color: var(--ink-soft);
    font-size: var(--type-sm);
    line-height: 1.5;
}

.ss-state-feedback__actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px;
    margin-top: 4px;
}

.ss-state-feedback__skeleton {
    display: grid;
    gap: 8px;
    width: min(320px, 100%);
}

.ss-skeleton-line {
    display: block;
    height: 12px;
    background: var(--surface-strong);
    border-radius: 6px;
}

.ss-skeleton-line--title {
    width: 60%;
    justify-self: center;
}

.ss-skeleton-line--short {
    width: 72%;
    justify-self: center;
}
</style>
