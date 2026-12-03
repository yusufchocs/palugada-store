export type UnitStatus = 'AVAILABLE' | 'BOOKING' | 'SOLD';

/** What kind of device a unit is. An iPad is a tablet from Apple. */
export type ProductCategory = 'PHONE' | 'WATCH' | 'TABLET';

export type Brand = {
    id: number;
    name: string;
};

/** A brand as listed in the public catalog filter, which needs its slug. */
export type CatalogBrand = Brand & {
    slug: string;
};

export type Product = {
    id: number;
    brand_id: number;
    brand?: Brand;
    category: ProductCategory;
    name: string;
    slug: string;
    /**
     * IMEI, or a serial number for a watch or tablet without one. Only
     * serialized for admin screens; hidden from the storefront.
     */
    imei?: string;
    masked_imei: string;
    variant: string;
    /** Whole rupiah; null until the owner fills it in. */
    price: number | null;
    battery_health: number | null;
    completeness: string;
    qc_passed: boolean;
    /** Keys of the checklist components this unit passed. */
    qc_checklist: string[] | null;
    qc_checklist_labels: string[];
    qc_notes: string | null;
    warranty_days: number;
    icloud_status: string;
    region: string;
    true_tone: string;
    face_id: string;
    physical_condition: string;
    service_history: string;
    is_featured: boolean;
    status: UnitStatus;
    images: string[];
    image_urls: string[];
    created_at: string;
    updated_at: string;
};

export type AppleModel = {
    name: string;
    storages: string[];
    colors: string[];
};

export type AppleSeries = {
    name: string;
    models: AppleModel[];
};

export type SelectOption = {
    value: string;
    label: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
};
