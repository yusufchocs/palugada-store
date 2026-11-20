import { show } from '@/actions/App/Http/Controllers/CatalogController';
import { formatRupiah } from '@/lib/format';
import type { Product } from '@/types';
import { Link } from '@inertiajs/react';

export default function ProductCard({
    product,
    badge = `Garansi ${product.warranty_days} Hari`,
}: {
    product: Product;
    badge?: string;
}) {
    return (
        <Link
            href={show.url(product.slug)}
            prefetch
            className="group flex flex-col rounded-[24px] border border-[#E8E8ED] bg-white p-4 transition-all duration-200 ease-out hover:-translate-y-1 hover:shadow-[0_16px_35px_rgba(0,0,0,0.08)]"
        >
            <div className="relative flex h-72 items-center justify-center overflow-hidden rounded-[18px] bg-photo-bg md:h-80">
                <span className="absolute top-3 left-3 rounded-full bg-primary px-3 py-1 text-[11px] font-bold text-white">
                    {badge}
                </span>

                {product.image_urls[0] ? (
                    <img
                        src={product.image_urls[0]}
                        alt={product.model_name}
                        loading="lazy"
                        className="h-full w-full object-contain p-6 transition-transform duration-300 group-hover:scale-105"
                    />
                ) : (
                    <span className="text-xs text-muted">Foto menyusul</span>
                )}
            </div>

            <div className="mt-4 flex flex-1 flex-col gap-1">
                <p className="text-xs font-extrabold tracking-wide text-primary uppercase">
                    {product.variant}
                </p>
                <h3 className="text-xl font-bold text-ink">
                    {product.model_name}
                </h3>
                <p className="text-sm text-muted">
                    Unit Terverifikasi · QC Lolos
                </p>

                <div className="mt-3 flex items-center justify-between">
                    <p className="text-lg font-black text-primary md:text-2xl">
                        {formatRupiah(product.selling_price)}
                    </p>
                    <span className="rounded-full bg-slate-100 px-3.5 py-1.5 text-xs font-bold text-ink transition group-hover:bg-primary group-hover:text-white">
                        Lihat Detail
                    </span>
                </div>
            </div>
        </Link>
    );
}
