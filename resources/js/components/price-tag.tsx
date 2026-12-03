import { formatRupiah } from '@/lib/format';
import type { Product } from '@/types';

/** A unit's price. One entered without a price sends the buyer to ask. */
export default function PriceTag({
    product,
    className = '',
}: {
    product: Product;
    className?: string;
}) {
    return (
        <p
            className={`font-semibold tracking-tight ${product.price === null ? 'text-muted' : 'text-ink'} ${className}`}
        >
            {product.price === null
                ? 'Tanya harga'
                : formatRupiah(product.price)}
        </p>
    );
}
