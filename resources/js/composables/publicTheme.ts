export interface PublicThemeTokens {
    preset?: string | null;
    tint?: number | null;
    primary?: string | null;
    use_identity_color?: boolean;
    accent?: string | null;
}

const PRESET_TINT_MAP: Record<string, number> = {
    editorial: 2.5,
    institutional: 4,
    campus: 6,
};

export const publicThemeStyle = (theme?: PublicThemeTokens) => {
    const primary = theme?.primary || '#3157a4';
    const accent = theme?.accent || '#fbc128';
    const tintValue = typeof theme?.tint === 'number'
        ? theme.tint
        : (PRESET_TINT_MAP[theme?.preset ?? 'editorial'] ?? 2.5);
    const tint = `${tintValue}%`;

    return {
        '--school-primary': primary,
        '--public-primary': primary,
        '--public-accent': accent,
        '--public-tint': tint,
        '--public-surface': 'var(--surface, #ffffff)',
        '--public-paper': `color-mix(in srgb, ${primary} ${tint}, white)`,
        '--public-panel-surface': 'var(--surface, #ffffff)',
        '--public-ink': `color-mix(in srgb, ${primary} 28%, var(--mix-deep, #0b0f14))`,
        '--public-muted': `color-mix(in srgb, ${primary} 14%, #475569)`,
        '--public-muted-strong': `color-mix(in srgb, ${primary} 20%, #334155)`,
        '--public-panel-border': `color-mix(in srgb, ${primary} 16%, #cbd5e1)`,
        '--public-hero-contrast': `color-mix(in srgb, ${primary} 28%, var(--mix-deep, #0b0f14))`,
        '--public-deep': `color-mix(in srgb, ${primary} 45%, var(--mix-deep, #0b0f14))`,
        '--public-deep-hover': `color-mix(in srgb, ${primary} 32%, var(--mix-deep, #0b0f14))`,
        '--public-link': `color-mix(in srgb, ${primary} 88%, var(--mix-deep, #0b0f14))`,
        '--public-on-deep': 'var(--topbar-ribbon-ink, #ffffff)',
        '--public-on-deep-muted': `color-mix(in srgb, var(--topbar-ribbon-ink, #ffffff) 82%, ${primary})`,
    };
};
