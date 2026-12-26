<script setup lang="ts">
import { useShowMore } from '@/composables/useShowMore';
import { useConfirmedDialogClose } from '@/composables/useUnsavedDialog';
import { requestConfirmation } from '@/composables/useActionConfirmation';
import AppButton from '@/components/AppButton.vue';
import MetricSummaryCard from '@/components/MetricSummaryCard.vue';
import { formatDate as formatDateShared, formatDateTime } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import RowActionButton from '@/components/RowActionButton.vue';
import AppLayout from '../../layouts/AppLayout.vue';

interface ClassItem { id: number; name: string; grade_level: number }
interface Announcement { id: number; title: string; body: string; audience_role?: string | null; attachment_name?: string | null; published_at: string | null; expires_at?: string | null; author: { name: string }; class_group?: { name: string } | null }
interface CalendarEvent { id: number; title: string; description?: string | null; event_type: string; starts_at: string; ends_at?: string | null; audience_role?: string | null; creator: { name: string }; class_group?: { name: string } | null }
interface NotificationItem { id: number; title: string; body?: string | null; action_url?: string | null; read_at?: string | null; created_at: string }

const props = defineProps<{
    announcements: Announcement[];
    events: CalendarEvent[];
    notifications: NotificationItem[];
    unread_count?: number;
    classes: ClassItem[];
    active_tab: string;
    can_manage: boolean;
    can_chat: boolean;
}>();

const communicationBase = window.location.pathname.startsWith('/guru/') ? '/guru' : '/komunikasi';
const tab = ref(['announcements', 'calendar', 'notifications'].includes(props.active_tab) ? props.active_tab : 'announcements');
const showAnnouncementForm = ref(false);
const showEventForm = ref(false);
const activeOverlay = computed(() => showAnnouncementForm.value || showEventForm.value);
const overlayRoot = ref<HTMLElement | null>(null);
let overlayTrigger: HTMLElement | null = null;
watch(activeOverlay, async (open) => {
    if (open) {
        overlayTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        await nextTick();
        overlayRoot.value?.querySelector<HTMLElement>('input, textarea, select, button')?.focus();
    } else {
        await nextTick();
        overlayTrigger?.focus();
        overlayTrigger = null;
    }
});
const handleOverlayKeydown = (event: KeyboardEvent) => {
    if (!activeOverlay.value) return;
    if (event.key === 'Escape') {
        showAnnouncementForm.value = false;
        showEventForm.value = false;
    }
    if (event.key !== 'Tab' || !overlayRoot.value) return;
    const focusable = Array.from(overlayRoot.value.querySelectorAll<HTMLElement>('button:not([disabled]), input:not([disabled]), textarea:not([disabled]), select:not([disabled]), a[href]'));
    const first = focusable[0];
    const last = focusable.at(-1);
    if (first && last && ((event.shiftKey && document.activeElement === first) || (!event.shiftKey && document.activeElement === last))) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    }
};
onMounted(() => document.addEventListener('keydown', handleOverlayKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', handleOverlayKeydown));
const unreadCount = computed(() => props.unread_count ?? props.notifications.filter((item) => !item.read_at).length);

const audienceOptions = [
    { value: '', label: 'Semua warga sekolah' },
    { value: 'principal', label: 'Kepala sekolah' },
    { value: 'teacher', label: 'Guru' },
    { value: 'homeroom', label: 'Wali kelas' },
    { value: 'student', label: 'Siswa' },
    { value: 'parent', label: 'Orang tua' },
];

const announcementForm = useForm({ title: '', body: '', audience_role: '', class_group_id: '', expires_at: '', attachment: null as File | null });
const eventForm = useForm({ title: '', description: '', event_type: 'academic', starts_at: '', ends_at: '', audience_role: '', class_group_id: '' });
const classAllowed = (role: string) => !['parent', 'principal', 'admin', 'operator'].includes(role);
watch(() => announcementForm.audience_role, (role) => { if (!classAllowed(role)) announcementForm.class_group_id = ''; });
watch(() => eventForm.audience_role, (role) => { if (!classAllowed(role)) eventForm.class_group_id = ''; });
const audienceLabel = (role?: string | null, group?: { name: string } | null) => {
    const label = audienceOptions.find((option) => option.value === (role ?? ''))?.label ?? role ?? 'Semua warga sekolah';
    return group ? `${label} · ${group.name}` : label;
};
const eventTypeLabel = (type: string) => ({ academic: 'Akademik', exam: 'Ujian', holiday: 'Libur', meeting: 'Rapat', activity: 'Kegiatan' } as Record<string, string>)[type] ?? type;

const formatDate = (value?: string | null) => formatDateTime(value);

const handleAttachment = (event: Event) => {
    announcementForm.attachment = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const submitAnnouncement = () => announcementForm.post(`${communicationBase}/pengumuman`, {
    forceFormData: true,
    onSuccess: () => { announcementForm.reset(); showAnnouncementForm.value = false; tab.value = 'announcements'; },
});

const submitEvent = () => eventForm.post(`${communicationBase}/kalender`, {
    onSuccess: () => { eventForm.reset(); showEventForm.value = false; tab.value = 'calendar'; },
});

const remove = async (url: string, label: string) => {
    if (await requestConfirmation(`Hapus ${label}?`)) router.delete(url, { preserveScroll: true });
};

const markRead = (notification: NotificationItem) => {
    const followAction = () => {
        if (notification.action_url) router.visit(notification.action_url);
    };
    if (!notification.read_at) {
        router.post(`${communicationBase}/notifikasi/${notification.id}/baca`, {}, { preserveScroll: true, onSuccess: followAction });
        return;
    }
    followAction();
};
const requestAnnouncementClose = useConfirmedDialogClose(announcementForm, () => { showAnnouncementForm.value = false; announcementForm.reset(); announcementForm.clearErrors(); });
const requestEventClose = useConfirmedDialogClose(eventForm, () => { showEventForm.value = false; eventForm.reset(); eventForm.clearErrors(); });
const announcementList = useShowMore(() => props.announcements);
const eventList = useShowMore(() => props.events);
const notificationList = useShowMore(() => props.notifications);
</script>

<template>
    <AppLayout title="Komunikasi">
        <Head title="Komunikasi Sekolah" />
        <div class="view communication-page space-y-6">
            <header class="communication-hero">
                <div>
                    <h1>Pengumuman & agenda</h1>
                    <p>Bagikan informasi sekolah, lihat jadwal kegiatan, dan pantau notifikasi Anda.</p>
                </div>
                <div class="hero-actions">
                    <Link v-if="can_chat" class="secondary-button ui-button ui-button--secondary ui-button--md" :href="`${communicationBase}/chat`">Chat kelas</Link>
                </div>
            </header>

            <section class="ss-summary-grid ss-summary-grid--3" aria-label="Ringkasan informasi">
                <MetricSummaryCard
                    label="Pengumuman"
                    :value="announcements.length"
                    note="yang dapat Anda lihat"
                    tone="blue"
                    icon="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"
                />
                <MetricSummaryCard
                    label="Agenda"
                    :value="events.length"
                    note="sejak bulan lalu"
                    tone="violet"
                    icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                />
                <MetricSummaryCard
                    label="Belum dibaca"
                    :value="unreadCount"
                    note="dari 50 notifikasi terbaru"
                    tone="amber"
                    icon="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
                />
            </section>

            <section class="panel overflow-hidden">
                <div class="comm-tabs" aria-label="Bagian informasi sekolah">
                    <button type="button" :class="{ active: tab === 'announcements' }" :aria-pressed="tab === 'announcements'" @click="tab = 'announcements'">Pengumuman <b>{{ announcements.length }}</b></button>
                    <button type="button" :class="{ active: tab === 'calendar' }" :aria-pressed="tab === 'calendar'" @click="tab = 'calendar'">Agenda <b>{{ events.length }}</b></button>
                    <button type="button" :class="{ active: tab === 'notifications' }" :aria-pressed="tab === 'notifications'" @click="tab = 'notifications'">Notifikasi <span v-if="unreadCount">{{ unreadCount }}</span></button>
                </div>

                <div v-if="tab === 'announcements'" class="comm-list">
                    <div class="list-heading"><div><h2>Pengumuman sekolah</h2><p>Informasi yang masih berlaku untuk Anda dan pengumuman yang Anda buat.</p></div><AppButton variant="primary" v-if="can_manage" type="button" class="primary-button" @click="showAnnouncementForm = true">Buat pengumuman</AppButton></div>
                    <article v-for="item in announcementList.shown" :key="item.id" class="announcement-card">
                        <div class="announcement-date"><template v-if="item.published_at"><strong>{{ new Date(item.published_at).getDate() }}</strong><span>{{ formatDateShared(item.published_at).split(' ')[1] ?? '—' }}</span></template><span v-else>—</span></div>
                        <div class="comm-body">
                            <p class="eyebrow">{{ audienceLabel(item.audience_role, item.class_group) }}</p>
                            <h2>{{ item.title }}</h2>
                            <p>{{ item.body }}</p>
                            <small>{{ item.author.name }} · Terbit {{ formatDate(item.published_at) }}<template v-if="item.expires_at"> · Berlaku sampai {{ formatDate(item.expires_at) }}</template></small>
                        </div>
                        <div class="comm-actions">
                            <AppButton variant="secondary" as="a" v-if="item.attachment_name" class="secondary-button" :href="`/komunikasi/pengumuman/${item.id}/lampiran`">Lampiran</AppButton>
                            <RowActionButton v-if="can_manage" action="delete" label="Hapus" :aria-label="`Hapus pengumuman ${item.title}`" @click="remove(`/komunikasi/pengumuman/${item.id}`, `pengumuman “${item.title}”`)" />
                        </div>
                    </article>
                    <AppButton v-if="announcementList.remaining" type="button" variant="secondary" class="show-more" @click="announcementList.showMore()">Tampilkan lagi ({{ announcementList.remaining }} pengumuman)</AppButton>
                    <div v-if="!announcements.length" class="empty-state"><strong>Belum ada pengumuman</strong><p>Informasi terbaru sekolah akan tampil di sini.</p></div>
                </div>

                <div v-else-if="tab === 'calendar'" class="comm-list timeline-list">
                    <div class="list-heading"><div><h2>Agenda sekolah</h2><p>Kegiatan mulai dari satu bulan terakhir, diurutkan menurut waktu mulai.</p></div><AppButton variant="primary" icon="plus" v-if="can_manage" type="button" class="primary-button" @click="showEventForm = true">Tambah agenda</AppButton></div>
                    <article v-for="event in eventList.shown" :key="event.id" class="timeline-event">
                        <div class="timeline-dot" :data-type="event.event_type"></div>
                        <div class="comm-body">
                            <p class="eyebrow">{{ eventTypeLabel(event.event_type) }} · {{ audienceLabel(event.audience_role, event.class_group) }}</p>
                            <h2>{{ event.title }}</h2>
                            <p>{{ event.description || 'Tidak ada keterangan tambahan.' }}</p>
                            <small>{{ formatDate(event.starts_at) }}<template v-if="event.ends_at"> — {{ formatDate(event.ends_at) }}</template></small>
                        </div>
                        <RowActionButton v-if="can_manage" action="delete" label="Hapus" :aria-label="`Hapus agenda ${event.title}`" @click="remove(`/komunikasi/kalender/${event.id}`, `agenda “${event.title}”`)" />
                    </article>
                    <AppButton v-if="eventList.remaining" type="button" variant="secondary" class="show-more" @click="eventList.showMore()">Tampilkan lagi ({{ eventList.remaining }} agenda)</AppButton>
                    <div v-if="!events.length" class="empty-state"><strong>Belum ada agenda</strong><p>Agenda akademik akan tampil secara kronologis.</p></div>
                </div>

                <div v-else class="comm-list">
                    <div class="list-heading"><div><h2>Notifikasi Anda</h2><p>Pilih notifikasi untuk menandainya telah dibaca.</p></div></div>
                    <div class="notification-toolbar"><span>{{ unreadCount }} belum dibaca</span><AppButton variant="ghost" size="sm" v-if="unreadCount" type="button" class="text-button" @click="router.post(`${communicationBase}/notifikasi/baca-semua`)">Tandai semua dibaca</AppButton></div>
                    <button v-for="item in notificationList.shown" :key="item.id" type="button" class="notification-item" :class="{ unread: !item.read_at }" @click="markRead(item)">
                        <span class="notification-dot"></span><span><strong>{{ item.title }}</strong><small>{{ item.body }} · {{ formatDate(item.created_at) }}</small></span>
                    </button>
                    <AppButton v-if="notificationList.remaining" type="button" variant="secondary" class="show-more" @click="notificationList.showMore()">Tampilkan lagi ({{ notificationList.remaining }} notifikasi)</AppButton>
                    <div v-if="!notifications.length" class="empty-state"><strong>Belum ada notifikasi</strong><p>Pemberitahuan pribadi akan tampil di sini.</p></div>
                </div>
            </section>
        </div>

        <div v-if="showAnnouncementForm" ref="overlayRoot" class="modal-backdrop" @click.self="requestAnnouncementClose" @keydown.esc.stop.prevent="requestAnnouncementClose">
            <form class="modal-card" role="dialog" aria-modal="true" aria-labelledby="announcement-title" @submit.prevent="submitAnnouncement">
                <div class="modal-heading"><div><p class="eyebrow">Informasi baru</p><h2 id="announcement-title">Buat pengumuman</h2><p>Pengumuman langsung terbit. Notifikasi dibuat untuk akun aktif yang sesuai sasaran; jumlah penerima ditampilkan setelah terbit.</p></div><AppButton variant="secondary" type="button" aria-label="Tutup formulir pengumuman" @click="requestAnnouncementClose">×</AppButton></div>
                <label>Judul <input v-model="announcementForm.title" required maxlength="180" placeholder="Jadwal pembagian rapor" /><small v-if="announcementForm.errors.title" class="form-error">{{ announcementForm.errors.title }}</small></label>
                <label>Isi pengumuman <textarea v-model="announcementForm.body" required rows="5" placeholder="Tuliskan informasi yang perlu diketahui penerima." /><small v-if="announcementForm.errors.body" class="form-error">{{ announcementForm.errors.body }}</small></label>
                <div class="form-grid"><label>Sasaran<select v-model="announcementForm.audience_role"><option v-for="option in audienceOptions" :key="option.value" :value="option.value">{{ option.label }}</option></select><small v-if="announcementForm.errors.audience_role" class="form-error">{{ announcementForm.errors.audience_role }}</small></label><label>Rombel (opsional)<select v-model="announcementForm.class_group_id" :disabled="!classAllowed(announcementForm.audience_role)"><option value="">Semua rombel</option><option v-for="item in classes" :key="item.id" :value="item.id">{{ item.name }}</option></select><small v-if="announcementForm.errors.class_group_id" class="form-error">{{ announcementForm.errors.class_group_id }}</small></label></div>
                <p class="form-hint">Jika memilih rombel, penerima dibatasi pada siswa terdaftar dan guru yang memiliki penugasan mengajar di rombel tersebut. Sasaran orang tua dan kepala sekolah berlaku untuk seluruh sekolah.</p>
                <div class="form-grid"><label>Berlaku sampai (opsional)<input v-model="announcementForm.expires_at" type="datetime-local" /><small v-if="announcementForm.errors.expires_at" class="form-error">{{ announcementForm.errors.expires_at }}</small></label><label>Lampiran (opsional)<input type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" @change="handleAttachment" /><small>PDF, Word, Excel, atau gambar · maks. 10 MB</small><small v-if="announcementForm.errors.attachment" class="form-error">{{ announcementForm.errors.attachment }}</small></label></div>
                <p v-if="announcementForm.hasErrors" class="form-error" role="alert">Periksa kolom yang ditandai sebelum menerbitkan.</p>
                <div class="modal-actions"><AppButton variant="secondary"  type="button" class="secondary-button" :disabled="announcementForm.processing" @click="requestAnnouncementClose">Batal</AppButton><AppButton variant="primary" :loading="announcementForm.processing" type="submit" class="primary-button" :disabled="announcementForm.processing">{{ announcementForm.processing ? 'Menerbitkan…' : 'Terbitkan pengumuman' }}</AppButton></div>
            </form>
        </div>

        <div v-if="showEventForm" ref="overlayRoot" class="modal-backdrop" @click.self="requestEventClose" @keydown.esc.stop.prevent="requestEventClose">
            <form class="modal-card" role="dialog" aria-modal="true" aria-labelledby="event-title" @submit.prevent="submitEvent">
                <div class="modal-heading"><div><p class="eyebrow">Kalender sekolah</p><h2 id="event-title">Tambah agenda</h2><p>Agenda tersimpan di halaman ini. Untuk mengirim notifikasi, buat pengumuman terpisah.</p></div><AppButton variant="secondary" type="button" aria-label="Tutup formulir agenda" @click="requestEventClose">×</AppButton></div>
                <label>Nama agenda<input v-model="eventForm.title" required maxlength="180" placeholder="Rapat orang tua" /><small v-if="eventForm.errors.title" class="form-error">{{ eventForm.errors.title }}</small></label>
                <label>Keterangan (opsional)<textarea v-model="eventForm.description" rows="3" /><small v-if="eventForm.errors.description" class="form-error">{{ eventForm.errors.description }}</small></label>
                <div class="form-grid"><label>Jenis<select v-model="eventForm.event_type"><option value="academic">Akademik</option><option value="exam">Ujian</option><option value="holiday">Libur</option><option value="meeting">Rapat</option><option value="activity">Kegiatan</option></select><small v-if="eventForm.errors.event_type" class="form-error">{{ eventForm.errors.event_type }}</small></label><label>Sasaran<select v-model="eventForm.audience_role"><option v-for="option in audienceOptions" :key="option.value" :value="option.value">{{ option.label }}</option></select><small v-if="eventForm.errors.audience_role" class="form-error">{{ eventForm.errors.audience_role }}</small></label></div>
                <div class="form-grid"><label>Mulai<input v-model="eventForm.starts_at" required type="datetime-local" /><small v-if="eventForm.errors.starts_at" class="form-error">{{ eventForm.errors.starts_at }}</small></label><label>Selesai (opsional)<input v-model="eventForm.ends_at" type="datetime-local" /><small v-if="eventForm.errors.ends_at" class="form-error">{{ eventForm.errors.ends_at }}</small></label></div>
                <label>Rombel (opsional)<select v-model="eventForm.class_group_id" :disabled="!classAllowed(eventForm.audience_role)"><option value="">Semua rombel</option><option v-for="item in classes" :key="item.id" :value="item.id">{{ item.name }}</option></select><small v-if="eventForm.errors.class_group_id" class="form-error">{{ eventForm.errors.class_group_id }}</small></label>
                <p class="form-hint">Sasaran orang tua dan kepala sekolah berlaku untuk seluruh sekolah.</p>
                <p v-if="eventForm.hasErrors" class="form-error" role="alert">Periksa kolom yang ditandai sebelum menyimpan.</p>
                <div class="modal-actions"><AppButton variant="secondary"  type="button" class="secondary-button" :disabled="eventForm.processing" @click="requestEventClose">Batal</AppButton><AppButton variant="primary" :loading="eventForm.processing" type="submit" class="primary-button" :disabled="eventForm.processing">{{ eventForm.processing ? 'Menyimpan…' : 'Simpan agenda' }}</AppButton></div>
            </form>
        </div>
    </AppLayout>
</template>

<style scoped>
.communication-hero,.hero-actions,.comm-actions,.modal-actions,.notification-toolbar{display:flex;align-items:center}.communication-hero,.notification-toolbar{justify-content:space-between}.communication-hero{gap:1.5rem}.hero-actions,.comm-actions,.modal-actions{gap:.75rem}.comm-tabs{display:flex;gap:.35rem;padding:1rem 1.25rem;border-bottom:1px solid var(--line)}.comm-tabs button{padding:.6rem .9rem;border-radius:8px;color:var(--ink-soft);font-size:var(--type-control);font-weight:var(--weight-bold)}.comm-tabs button.active{background:var(--primary-soft);color:var(--primary-strong)}.comm-tabs span{margin-left:.25rem;padding:.1rem .4rem;border-radius:999px;background:var(--red);color:#fff;font-size:var(--type-meta)}.comm-list{display:grid;gap:.8rem;padding:1.25rem}.announcement-card,.timeline-event{display:flex;align-items:flex-start;gap:1rem;padding:1rem;color:var(--ink);border:1px solid var(--line);border-radius:8px;background:var(--surface)}.announcement-date{width:3.5rem;flex:0 0 auto;display:grid;place-items:center;padding:.55rem;border-radius:8px;background:var(--primary-soft);color:var(--primary-strong)}.announcement-date strong{font-size:1.25rem;line-height:1}.announcement-date span{font-size:var(--type-meta);}.comm-body{min-width:0;flex:1}.comm-body h2,.modal-heading h2{margin:.2rem 0 .35rem;color:var(--ink);font-size:1rem;font-weight:var(--weight-bold)}.comm-body>p{color:var(--ink-soft);font-size:var(--type-sm);white-space:pre-line}.comm-body small{display:block;margin-top:.65rem;color:var(--ink-faint)}.danger-link{color:var(--red);font-size:var(--type-control);font-weight:var(--weight-bold)}.timeline-list{position:relative}.timeline-event{border-left:3px solid var(--primary-soft)}.timeline-dot{width:.75rem;height:.75rem;margin-top:.35rem;border-radius:50%;background:var(--primary)}.timeline-dot[data-type='exam']{background:var(--red)}.timeline-dot[data-type='holiday']{background:var(--green)}.notification-toolbar{padding:.35rem .25rem .8rem;color:var(--ink-soft);font-size:var(--type-meta)}.notification-item{width:100%;display:flex;align-items:flex-start;gap:.75rem;padding:1rem;color:var(--ink);border:1px solid var(--line);border-radius:8px;text-align:left;background:var(--surface)}.notification-item.unread{border-color:var(--primary);background:var(--primary-soft)}.notification-dot{width:.55rem;height:.55rem;margin-top:.35rem;border-radius:50%;background:var(--line-strong)}.notification-item.unread .notification-dot{background:var(--primary)}.notification-item strong{display:block;color:var(--ink)}.notification-item small{display:block;margin-top:.25rem;color:var(--ink-soft)}.empty-state{padding:3rem 1rem;text-align:center;color:var(--ink-soft)}.empty-state strong{display:block;color:var(--ink)}.modal-backdrop{position:fixed;inset:0;z-index:80;display:grid;place-items:center;padding:1rem;background:rgb(15 23 42/.56)}.modal-card{width:min(650px,100%);max-height:90vh;overflow:auto;display:grid;gap:1rem;padding:1.35rem;color:var(--ink);border:1px solid var(--line);border-radius:8px;background:var(--surface)}.modal-heading{display:flex;justify-content:space-between}.modal-card label{display:grid;gap:.4rem;color:var(--ink-soft);font-size:var(--type-meta);font-weight:var(--weight-semibold)}.modal-card input,.modal-card select,.modal-card textarea{width:100%;padding:.65rem .75rem;color:var(--ink);background:var(--surface-subtle);border:1px solid var(--line-strong);border-radius:8px}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem}.modal-actions{justify-content:flex-end}.form-error{color:var(--red);font-size:var(--type-meta)}@media(max-width:760px){.communication-hero,.announcement-card{flex-direction:column}.form-grid{grid-template-columns:1fr}.announcement-date{width:auto;display:flex;gap:.3rem}}
.comm-notice { padding: .9rem 1rem; border: 1px solid var(--line); border-radius: 8px; background: var(--green-soft); color: var(--ink); font-size: var(--type-sm); }
.comm-tabs { flex-wrap: wrap; }
.comm-tabs button { min-height: 44px; }
.comm-tabs b { margin-left: .25rem; color: var(--ink-soft); font-weight: var(--weight-bold); }
.list-heading { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .15rem 0 .4rem; }
.list-heading h2 { color: var(--ink); font-size: var(--type-md); font-weight: var(--weight-bold); }
.list-heading p, .modal-heading p:not(.eyebrow), .form-hint { margin-top: .3rem; color: var(--ink-soft); font-size: var(--type-meta); line-height: 1.5; }
.comm-body h2, .comm-body p, .comm-body small, .notification-item small { overflow-wrap: anywhere; }
.comm-actions { flex-wrap: wrap; }
.modal-card input, .modal-card select, .modal-card button { min-height: 44px; }
.modal-card select:disabled { opacity: .55; }
.modal-card label small { font-weight: var(--weight-regular); }
.modal-card .form-error { color: var(--red); }
.modal-heading > button { align-self: flex-start; flex: 0 0 44px; }
@media (max-width: 760px) {
    .comm-list { padding: 1rem; }
    .list-heading { align-items: stretch; flex-direction: column; }
    .list-heading button { width: 100%; }
    .comm-actions { width: 100%; }
    .timeline-event { flex-wrap: wrap; }
    .modal-actions { flex-wrap: wrap; }
    .communication-page .communication-hero { align-items: stretch; }
}
.communication-page .communication-hero { padding: 0; background: transparent; border: 0; border-radius: 0; box-shadow: none; }
.communication-page .communication-hero .eyebrow { margin: 0 0 .5rem; color: var(--primary); font-size: var(--type-meta); font-weight: var(--weight-semibold); text-transform: none; }
.communication-page .communication-hero h1 { margin: 0; color: var(--ink); font-size: var(--type-2xl); font-weight: var(--weight-semibold); letter-spacing: -.04em; line-height: 1.2; }
.communication-page .communication-hero p:not(.eyebrow) { max-width: 600px; margin: .5rem 0 0; color: var(--ink-soft); font-size: var(--type-md); line-height: 1.55; }
.communication-page > .panel { background: var(--surface); border: 1px solid var(--line); border-radius: 8px; box-shadow: none; }
.modal-backdrop { display: grid; place-items: center; padding: 1rem; background: rgb(19 32 51 / 45%); backdrop-filter: blur(3px); }
.modal-card { align-content: start; width: min(580px, 100%); max-height: min(90dvh, 860px); height: auto; gap: 1rem; padding: clamp(18px, 3vw, 28px); overflow-y: auto; overscroll-behavior: contain; border: 1px solid var(--line); border-radius: 8px; box-shadow: 0 24px 80px rgb(15 23 42 / 25%); }
.modal-heading { position: sticky; top: calc(-1 * clamp(18px, 3vw, 28px)); z-index: 2; gap: 1rem; margin-top: calc(-1 * clamp(18px, 3vw, 28px)); padding-top: clamp(18px, 3vw, 28px); padding-bottom: .75rem; background: var(--surface); border-bottom: 1px solid var(--line); }
.modal-actions { position: sticky; bottom: calc(-1 * clamp(18px, 3vw, 28px)); z-index: 2; margin-bottom: calc(-1 * clamp(18px, 3vw, 28px)); padding: 1rem 0 clamp(18px, 3vw, 28px); background: var(--surface); border-top: 1px solid var(--line); }
.modal-card :is(input, select, textarea):focus-visible, .modal-card button:focus-visible { outline: 3px solid var(--primary); outline-offset: 2px; }
@media (max-width: 600px) { .modal-backdrop { padding: .75rem; } .modal-card { max-height: 92dvh; border-radius: 8px; } }
</style>
