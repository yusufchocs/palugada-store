import { show } from '@/actions/App/Http/Controllers/CatalogController';
import imageIcon from '@/images/design/image.svg';
import PriceTag from '@/components/price-tag';
import { Availability, UnitSpecs } from '@/components/unit-availability';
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
            className="group flex h-full flex-col overflow-hidden rounded-[18px] border border-border bg-white transition duration-300 ease-glide hover:border-border-input hover:shadow-[0_16px_35px_rgba(0,0,0,0.08)] active:scale-[0.99]"
        >
            <div
                className={`relative flex aspect-square items-center justify-center ${
                    product.image_urls[0] ? 'bg-white' : 'bg-photo-bg'
                }`}
            >
                {product.image_urls[0] ? (
                    <img
                        src={product.image_urls[0]}
                        alt={`${product.name} ${product.variant}`}
                        loading="lazy"
                        style={{
                            viewTransitionName: `unit-photo-${product.id}`,
                        }}
                        className="h-[83%] w-[83%] object-contain transition-[scale,translate] duration-500 ease-glide group-hover:-translate-y-1.5 group-hover:scale-[1.06]"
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
                <h3 className="text-sm font-semibold text-ink md:text-xl">
                    {product.name}
                </h3>
                <PriceTag product={product} className="text-base md:text-xl" />

                <div className="mt-auto flex flex-col gap-2 pt-2">
                    <div>
                        <Availability
                            product={product}
                            className="text-sm md:text-base"
                        />
                        <UnitSpecs product={product} className="mt-1 text-xs" />
                    </div>
                    <span className="inline-flex h-9 items-center justify-center rounded-full bg-primary px-4 text-sm font-semibold text-white transition group-hover:bg-primary-hover">
                        Lihat Detail
                    </span>
                </div>
            </div>
        </Link>
    );
}
