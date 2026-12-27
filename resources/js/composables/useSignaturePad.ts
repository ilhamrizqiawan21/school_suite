import { ref } from 'vue';

export const SIGNATURE_WIDTH = 600;
export const SIGNATURE_HEIGHT = 180;

/** Tanda tangan di atas kanvas. `onChange` menerima data PNG, atau teks kosong saat dihapus. */
export function useSignaturePad(onChange: (data: string) => void) {
    const signatureCanvas = ref<HTMLCanvasElement | null>(null);
    let drawing = false;

    const point = (event: PointerEvent) => {
        const rect = signatureCanvas.value!.getBoundingClientRect();
        return [(event.clientX - rect.left) * SIGNATURE_WIDTH / rect.width, (event.clientY - rect.top) * SIGNATURE_HEIGHT / rect.height] as const;
    };
    const startSignature = (event: PointerEvent) => {
        const canvas = signatureCanvas.value;
        const context = canvas?.getContext('2d');
        if (!canvas || !context) return;
        canvas.setPointerCapture(event.pointerId);
        context.lineWidth = 2;
        context.lineCap = 'round';
        context.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--ink').trim() || 'CanvasText';
        context.beginPath();
        context.moveTo(...point(event));
        drawing = true;
    };
    const moveSignature = (event: PointerEvent) => {
        if (!drawing) return;
        const context = signatureCanvas.value?.getContext('2d');
        context?.lineTo(...point(event));
        context?.stroke();
    };
    const finishSignature = () => {
        if (!drawing) return;
        drawing = false;
        onChange(signatureCanvas.value?.toDataURL('image/png') ?? '');
    };
    const clearSignature = () => {
        drawing = false;
        signatureCanvas.value?.getContext('2d')?.clearRect(0, 0, SIGNATURE_WIDTH, SIGNATURE_HEIGHT);
        onChange('');
    };

    return { signatureCanvas, startSignature, moveSignature, finishSignature, clearSignature };
}
