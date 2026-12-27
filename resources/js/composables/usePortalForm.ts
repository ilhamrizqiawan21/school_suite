import type { InertiaForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const failureMessages: Record<number, string> = {
    413: 'Berkas terlalu besar. Kecilkan atau kurangi berkasnya.',
    419: 'Halaman ini sudah terlalu lama terbuka. Salin isian Anda, muat ulang halaman, lalu kirim lagi.',
    429: 'Terlalu banyak kiriman dalam satu menit. Tunggu sebentar, lalu kirim lagi.',
};

/** Galat di luar validasi menjadi pesan di formulir, bukan jendela galat bawaan; isian pemakai tetap ada. */
export const failureHandlers = (report: (message: string) => void) => ({
    onHttpException: (response: { status: number }) => {
        report(failureMessages[response.status] ?? 'Server sedang bermasalah. Isian Anda masih ada, coba kirim lagi beberapa saat lagi.');
        return false;
    },
    onNetworkError: () => {
        report('Sambungan internet terputus. Isian Anda masih ada, coba kirim lagi.');
        return false;
    },
});

/** Pengiriman formulir tema portal: tahan bila ada yang kurang, lalu bawa pemakai ke isian yang bermasalah. */
export function usePortalForm(blockers: () => (string | false | null | undefined)[] = () => []) {
    const problems = ref<string[]>([]);

    const send = <T extends object>(form: InertiaForm<T>, path: string) => {
        problems.value = blockers().filter((reason): reason is string => Boolean(reason));
        if (problems.value.length) return;
        form.post(path, {
            forceFormData: true,
            preserveScroll: true,
            ...failureHandlers((message) => { problems.value = [message]; }),
            onSuccess: () => window.scrollTo({ top: 0 }),
            onError: (errors) => {
                problems.value = [...new Set(Object.values(errors as Record<string, string>))];
                void nextTick(() => document.querySelector<HTMLElement>('.pt [aria-invalid="true"]')?.focus());
            },
        });
    };

    return { problems, send };
}

export const newRequestKey = (prefix: string) => `${prefix}-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
