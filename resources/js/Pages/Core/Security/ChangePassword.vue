<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import FormField from '@/components/FormField.vue';
import { appUrl } from '@/lib/appUrl';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

defineProps<{ must_change_password?: boolean }>();

const form = useForm({ current_password: '', password: '', password_confirmation: '' });
const showCurrent = ref(false);
const showNew = ref(false);
const showConfirmation = ref(false);
const currentStatus = ref<'idle' | 'checking' | 'valid' | 'invalid' | 'error'>('idle');
const criteria = computed(() => [
    { label: 'Minimal 10 karakter', met: Array.from(form.password).length >= 10 },
    { label: 'Huruf besar', met: /\p{Lu}/u.test(form.password) },
    { label: 'Huruf kecil', met: /\p{Ll}/u.test(form.password) },
    { label: 'Angka', met: /[0-9]/.test(form.password) },
]);
let checkTimer: ReturnType<typeof setTimeout> | undefined;
let checkSequence = 0;

watch(() => form.current_password, (password) => {
    form.clearErrors('current_password');
    if (checkTimer) clearTimeout(checkTimer);
    const sequence = ++checkSequence;
    if (!password) {
        currentStatus.value = 'idle';
        return;
    }
    currentStatus.value = 'checking';
    checkTimer = setTimeout(() => { void checkCurrent(password, sequence); }, 500);
});

const checkCurrent = async (password: string, sequence: number) => {
    try {
        const response = await fetch(appUrl('/ganti-password/periksa'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ current_password: password }),
        });
        if (!response.ok) throw new Error('Pemeriksaan gagal');
        const result = await response.json();
        if (sequence === checkSequence && form.current_password === password) {
            currentStatus.value = result.valid ? 'valid' : 'invalid';
        }
    } catch {
        if (sequence === checkSequence && form.current_password === password) {
            currentStatus.value = 'error';
        }
    }
};

const currentPasswordError = computed(() => {
    if (form.errors.current_password) return form.errors.current_password;
    if (currentStatus.value === 'invalid') return 'Kata sandi saat ini salah.';
    if (currentStatus.value === 'error') return 'Pemeriksaan gagal. Coba lagi nanti.';
    return undefined;
});

const submit = () => form.put('/ganti-password', { onSuccess: () => form.reset() });
</script>

<template>
    <Head title="Ganti Kata Sandi" />
    <main class="password-page">
        <form class="password-card" novalidate @submit.prevent="submit">
            <div class="password-top">
                <div class="shield" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4" />
                    </svg>
                </div>
                <Link v-if="!must_change_password" href="/profil" class="back-link">Kembali ke Profil</Link>
            </div>
            <div class="password-intro">
                <h1>Ganti kata sandi</h1>
                <p>Gunakan minimal 10 karakter dengan huruf besar, huruf kecil, dan angka.</p>
            </div>

            <div class="password-fields">
                <FormField
                    id="current-password"
                    label="Kata sandi saat ini"
                    required
                    :error="currentPasswordError"
                    :hint="currentStatus === 'checking' ? 'Memeriksa kata sandi…' : undefined"
                    v-slot="{ inputId, describedBy, invalid }"
                >
                    <div class="password-input-wrap">
                        <input
                            :id="inputId"
                            v-model="form.current_password"
                            :type="showCurrent ? 'text' : 'password'"
                            autocomplete="current-password"
                            required
                            :aria-invalid="invalid"
                            :aria-describedby="describedBy"
                        />
                        <button
                            type="button"
                            class="eye-toggle"
                            :aria-label="showCurrent ? 'Sembunyikan kata sandi saat ini' : 'Tampilkan kata sandi saat ini'"
                            :aria-pressed="showCurrent"
                            @click="showCurrent = !showCurrent"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" />
                                <circle cx="12" cy="12" r="2.5" />
                                <path v-if="showCurrent" stroke-linecap="round" d="m4 4 16 16" />
                            </svg>
                        </button>
                    </div>
                    <p v-if="currentStatus === 'valid' && !currentPasswordError" class="feedback-valid" role="status">Kata sandi saat ini benar.</p>
                </FormField>

                <FormField
                    id="new-password"
                    label="Kata sandi baru"
                    required
                    :error="form.errors.password"
                    v-slot="{ inputId, describedBy, invalid }"
                >
                    <div class="password-input-wrap">
                        <input
                            :id="inputId"
                            v-model="form.password"
                            :type="showNew ? 'text' : 'password'"
                            autocomplete="new-password"
                            minlength="10"
                            required
                            :aria-invalid="invalid"
                            :aria-describedby="describedBy"
                        />
                        <button
                            type="button"
                            class="eye-toggle"
                            :aria-label="showNew ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru'"
                            :aria-pressed="showNew"
                            @click="showNew = !showNew"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" />
                                <circle cx="12" cy="12" r="2.5" />
                                <path v-if="showNew" stroke-linecap="round" d="m4 4 16 16" />
                            </svg>
                        </button>
                    </div>
                    <ul class="criteria-list" aria-label="Kriteria kata sandi">
                        <li v-for="criterion in criteria" :key="criterion.label" :class="criterion.met ? 'feedback-valid' : 'criterion'">
                            {{ criterion.met ? '✓' : '○' }} {{ criterion.label }}
                        </li>
                    </ul>
                </FormField>

                <FormField
                    id="confirm-password"
                    label="Konfirmasi kata sandi"
                    required
                    :error="form.errors.password_confirmation"
                    v-slot="{ inputId, describedBy, invalid }"
                >
                    <div class="password-input-wrap">
                        <input
                            :id="inputId"
                            v-model="form.password_confirmation"
                            :type="showConfirmation ? 'text' : 'password'"
                            autocomplete="new-password"
                            minlength="10"
                            required
                            :aria-invalid="invalid"
                            :aria-describedby="describedBy"
                        />
                        <button
                            type="button"
                            class="eye-toggle"
                            :aria-label="showConfirmation ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                            :aria-pressed="showConfirmation"
                            @click="showConfirmation = !showConfirmation"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" />
                                <circle cx="12" cy="12" r="2.5" />
                                <path v-if="showConfirmation" stroke-linecap="round" d="m4 4 16 16" />
                            </svg>
                        </button>
                    </div>
                    <p v-if="form.password_confirmation && !form.errors.password_confirmation" :class="form.password === form.password_confirmation ? 'feedback-valid' : 'criterion'">
                        {{ form.password === form.password_confirmation ? 'Kata sandi cocok.' : 'Kata sandi belum cocok.' }}
                    </p>
                </FormField>
            </div>

            <div class="password-actions">
                <AppButton variant="primary" :loading="form.processing" type="submit" :disabled="form.processing" class="w-full justify-center">
                    {{ form.processing ? 'Menyimpan…' : 'Simpan dan lanjutkan' }}
                </AppButton>
            </div>
        </form>
    </main>
</template>

<style scoped>
.password-page { min-height: 100dvh; display: grid; place-items: center; padding: 24px 16px; background: var(--canvas); }
.password-card { width: min(460px, 100%); display: grid; gap: 20px; padding: clamp(20px, 4vw, 32px); border: 1px solid var(--line); border-radius: var(--admin-radius, 8px); background: var(--surface); }
.shield { width: 40px; height: 40px; display: grid; place-items: center; border-radius: var(--admin-radius, 8px); background: var(--primary-soft); color: var(--primary-strong); }
.shield svg { width: 20px; height: 20px; }
.password-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.back-link { color: var(--ink-soft); font-size: var(--type-sm); font-weight: var(--weight-medium); text-decoration: none; }
.back-link:hover { color: var(--primary); text-decoration: underline; }
.back-link:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; border-radius: 6px; }
.password-intro { display: grid; gap: 6px; }
.password-card h1 { margin: 0; font-size: var(--type-2xl); line-height: 1.333; font-weight: var(--weight-semibold); color: var(--ink); }
.password-card p { margin: 0; font-size: var(--type-sm); color: var(--ink-soft); line-height: 1.5; }
.password-fields { display: grid; gap: 16px; }
.password-input-wrap { position: relative; display: flex; align-items: center; }
.password-input-wrap input { padding-right: 40px; }
.eye-toggle {
    position: absolute;
    right: 4px;
    display: grid;
    place-items: center;
    width: 28px;
    height: 28px;
    padding: 0;
    border: 0;
    border-radius: 6px;
    color: var(--ink-soft);
    background: transparent;
}
.eye-toggle:hover { color: var(--ink); background: var(--primary-soft); }
.eye-toggle:focus-visible { outline: 2px solid var(--primary); outline-offset: 1px; }
.eye-toggle svg { width: 16px; height: 16px; }
.criteria-list { display: grid; gap: 2px; margin: 4px 0 0; padding: 0; list-style: none; }
.feedback-valid { margin: 4px 0 0; color: var(--green); font-size: var(--type-xs); font-weight: var(--weight-medium); }
.criterion { color: var(--ink-soft); font-size: var(--type-xs); }
.password-actions { display: grid; }
</style>
