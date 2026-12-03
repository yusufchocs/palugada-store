import type { ProductCategory } from '@/types';

/** The same labels as App\Enums\ProductCategory::label(). */
export const categoryLabel: Record<ProductCategory, string> = {
    PHONE: 'HP',
    WATCH: 'Smartwatch',
    TABLET: 'Tablet / iPad',
};
