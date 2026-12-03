// Kontrak props Inertia halaman Pemda (PRD-Fitur-Pemda §6.6, DP13).
// Disediakan oleh Dev 2 (backend) agar Dev 1 (frontend) bisa membangun halaman pemda/{Recap,Standards,Queue}.vue.

export interface PemdaBase {
    regency: string;
    year: number;
    years: number[];
    can_write: boolean;
}

export interface PemdaRecapSummary {
    villages_total: number;
    villages_with_published: number;
    items_above_standard: number;
    items_no_reference: number;
    projects_in_review: number;
}

export interface PemdaDistrictRecap {
    name: string;
    villages_total: number;
    villages_with_published: number;
    items_above_standard: number;
    projects_in_review: number;
}

export interface PemdaVillageRecap {
    id: number;
    name: string;
    slug: string;
    district: string | null;
    projects_published: number;
    items_above_standard: number;
    items_no_reference: number;
    valid_mismatch_reporters: number;
    projects_in_review: number;
    has_any_audit: boolean;
}

export interface RecapProps extends PemdaBase {
    summary: PemdaRecapSummary;
    districts: PemdaDistrictRecap[];
    villages: PemdaVillageRecap[];
}

export interface PemdaStandardRow {
    id: number;
    code: string;
    name: string;
    unit: string;
    price_rp: number;
    source_ref: string;
    used_count: number;
}

export interface StandardsProps extends PemdaBase {
    fallback_year: number | null;
    standards: PemdaStandardRow[];
}

export interface PemdaQueueGroup {
    key: string;
    sample_name: string;
    units: string[];
    village_count: number;
    item_count: number;
    median_unit_price_rp: number | null;
    median_unit: string | null;
    village_names: string[];
}

export interface QueueProps extends PemdaBase {
    tab: 'open' | 'covered';
    counts: {
        open: number;
        covered: number;
    };
    groups: PemdaQueueGroup[];
}
