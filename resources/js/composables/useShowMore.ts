import { computed, onBeforeUnmount, reactive, ref } from 'vue';

const PAGE_SIZE = 10;

/** Di ponsel daftar panjang tampil sepuluh-sepuluh; di layar lebar tampil utuh. */
export function useShowMore<T>(items: () => T[]) {
    const phone = window.matchMedia('(max-width: 640px)');
    const isPhone = ref(phone.matches);
    const limit = ref(PAGE_SIZE);
    const update = () => { isPhone.value = phone.matches; };
    phone.addEventListener('change', update);
    onBeforeUnmount(() => phone.removeEventListener('change', update));

    const shown = computed(() => (isPhone.value ? items().slice(0, limit.value) : items()));
    const remaining = computed(() => items().length - shown.value.length);
    const showMore = () => { limit.value += PAGE_SIZE; };

    return reactive({ shown, remaining, showMore, isPhone, limit });
}
