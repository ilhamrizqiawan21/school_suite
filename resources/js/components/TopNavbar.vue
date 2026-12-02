<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface PageProps {
    auth?: {
        user?: {
            id: number;
            name: string;
            email: string;
            username?: string;
            role?: string;
            role_label?: string;
            avatar_url?: string | null;
        };
    };
    school?: {
        name: string;
    };
    [key: string]: unknown;
}

const page = usePage<PageProps>();
const user = computed(() => page.props.auth?.user);
const userInitials = computed(() => {
    if (!user.value?.name) return 'U';
    return user.value.name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase();
});
</script>

<template>
    <div class="topbar-user">
        <div v-if="user" class="flex items-center gap-2.5">
            <Link href="/profil" class="profile-button kp-profile-btn" title="Buka profil saya">
                <span class="avatar kp-avatar"><img v-if="user.avatar_url" :src="user.avatar_url" alt=""><template v-else>{{ userInitials }}</template></span>
                <div class="profile-copy">
                    <strong>{{ user.name }}</strong>
                    <small>{{ user.role_label }}</small>
                </div>
            </Link>

            <Link
                href="/logout"
                method="post"
                as="button"
                class="kp-logout-btn"
                title="Keluar / Logout"
                aria-label="Keluar / Logout"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </Link>
        </div>
        <div v-else>
            <Link href="/login" class="primary-button ui-button ui-button--primary ui-button--md">Masuk</Link>
        </div>
    </div>
</template>
<style scoped>
.kp-profile-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 4px 8px 4px 4px;
    border-radius: 8px;
    background: transparent !important;
    border: 0 !important;
    text-decoration: none;
    color: #ffffff;
}
.kp-profile-btn:hover { background: rgba(255, 255, 255, 0.1) !important; }
.kp-profile-btn .profile-copy strong { color: #ffffff; font-size: .875rem; font-weight: 600; display: block; line-height: 1.2; }
.kp-profile-btn .profile-copy small { color: var(--topbar-ribbon-muted, rgba(255, 255, 255, 0.72)); font-size: .75rem; display: block; line-height: 1.2; }
.kp-avatar {
    width: 32px;
    height: 32px;
    border-radius: 999px;
    background: var(--topbar-accent, #fbc128) !important;
    color: #053c2c !important;
    font-weight: 700;
    font-size: .75rem;
    display: grid;
    place-items: center;
    overflow: hidden;
    flex: 0 0 32px;
}
.kp-avatar img { width: 100%; height: 100%; object-fit: cover; }
.kp-logout-btn {
    display: inline-grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    background: rgba(255, 255, 255, 0.1);
    color: #ffffff;
    cursor: pointer;
    transition: background-color 140ms ease;
}
.kp-logout-btn:hover { background: rgba(255, 255, 255, 0.2); }
.kp-logout-btn svg { width: 17px; height: 17px; }
</style>
