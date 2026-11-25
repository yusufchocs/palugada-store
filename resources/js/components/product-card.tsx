import { show } from '@/actions/App/Http/Controllers/CatalogController';
import imageIcon from '@/images/design/image.svg';
import shieldIcon from '@/images/design/shield-check.svg';
import { formatShortPriceRange } from '@/lib/format';
import type { Product } from '@/types';
import { Link } from '@inertiajs/react';

export default function ProductCard({
    product,
    badge,
}: {
    product: Product;
    badge?: string;
}) {
    return (
        <Link
            href={show.url(product.slug)}
            prefetch
            className="group flex flex-col overflow-hidden rounded-[18px] border border-border bg-white transition duration-200 ease-out hover:-translate-y-1 hover:shadow-[0_16px_35px_rgba(0,0,0,0.08)]"
        >
            <div
                className={`relative flex aspect-square items-center justify-center ${
                    product.image_urls[0] ? 'bg-white' : 'bg-photo-bg'
                }`}
            >
                {product.image_urls[0] ? (
                    <img
                        src={product.image_urls[0]}
                        alt={`${product.model_name} ${product.variant}`}
                        loading="lazy"
                        className="h-[83%] w-[83%] object-contain"
                    />
                ) : (
                    <span className="flex flex-col items-center gap-2 text-xs font-medium text-muted">
                        <img src={imageIcon} alt="" />
                        Foto menyusul
                    </span>
                )}
                {badge && (
                    <span className="absolute top-3 left-3 text-xs font-semibold text-muted md:top-4 md:left-4">
                        {badge}
                    </span>
                )}
            </div>

            <div className="flex flex-1 flex-col gap-1 px-3 pt-3 pb-4 md:px-5 md:pt-4 md:pb-5">
                <p className="text-xs font-medium text-muted">
                    {product.variant}
                </p>
                <h3 className="text-sm font-semibold text-ink md:text-xl">
                    {product.model_name}
                </h3>
                {product.qc_passed && (
                    <p className="flex items-start gap-1 text-xs font-medium text-muted">
                        <img src={shieldIcon} alt="" className="mt-px" />
                        Unit Terverifikasi · QC Lolos
                    </p>
                )}

                <div className="mt-auto flex flex-col gap-2 pt-2">
                    <p className="text-sm font-semibold text-ink md:text-base">
                        {formatShortPriceRange(
                            product.price_min,
                            product.price_max,
                        )}
                    </p>
                    <span className="inline-flex h-9 items-center justify-center rounded-full bg-primary px-4 text-sm font-semibold text-white transition group-hover:bg-primary-hover">
                        Lihat Detail
                    </span>
                </div>
            </div>
        </Link>
    );
}
