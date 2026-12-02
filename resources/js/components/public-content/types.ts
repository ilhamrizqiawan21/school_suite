export interface DraftStatus {
    current_revision: number;
    draft_changes_count: number;
    active_revision: { revision_no: number; published_at: string | null } | null;
    scheduled_revision: { revision_no: number; publish_at: string | null; note: string | null } | null;
    can_publish: boolean;
    can_edit: boolean;
}

export interface PublicPageSummary {
    slug: string;
    label: string;
    url: string;
    has_seo: boolean;
    description: string;
    section_count: number;
    hidden_count: number;
    changed_count: number;
    source_summary: string;
    updated_at: string | null;
}

export interface PublicSectionItemRecord {
    id: number;
    uuid: string;
    sort_order: number;
    visible: boolean;
    visible_from: string | null;
    visible_until: string | null;
    title: string | null;
    subtitle: string | null;
    body: string | null;
    badge: string | null;
    icon: string | null;
    image_path: string | null;
    image_url: string | null;
    image_alt: string | null;
    link_url: string | null;
    link_label: string | null;
    meta: Record<string, unknown>;
}

export interface PublicSectionRecord {
    id: number;
    uuid: string;
    page: string;
    key: string;
    type: string;
    source_category: 'manual' | 'auto' | 'identity';
    visible: boolean;
    visible_from: string | null;
    visible_until: string | null;
    sort_order: number;
    eyebrow: string | null;
    title: string | null;
    subtitle: string | null;
    body: string | null;
    cta_label: string | null;
    cta_url: string | null;
    media_path: string | null;
    media_url: string | null;
    media_alt: string | null;
    options: Record<string, unknown>;
    is_dirty: boolean;
    items: PublicSectionItemRecord[];
}

export interface PublicSectionTypeOption {
    value: string;
    label: string;
    fields: {
        required: string[];
        allowed: string[];
        item_allowed: string[];
        option_allowed: string[];
        allows_schedule: boolean;
    };
    allows_items: boolean;
    allows_schedule: boolean;
}

export interface SeoSectionData {
    id: number;
    title: string;
    subtitle: string;
    media_path: string | null;
    media_url: string | null;
    media_alt: string;
}
