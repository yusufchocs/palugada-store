import type { Product } from '@/types';

/** "Ready" only while the unit can still be had; a booked one is not. */
export function Availability({
    product,
    className = '',
}: {
    product: Product;
    className?: string;
}) {
    const ready = product.status === 'AVAILABLE';

    return (
        <p
            className={`flex items-center gap-2 font-semibold ${ready ? 'text-ink' : 'text-disabled'} ${className}`}
        >
            <span aria-hidden="true" className="relative flex h-2 w-2">
                {ready && (
                    <span className="absolute inset-0 animate-ping-soft rounded-full bg-primary" />
                )}
                <span
                    className={`relative h-2 w-2 rounded-full ${ready ? 'bg-primary' : 'bg-border-input'}`}
                />
            </span>
            {ready ? 'Ready' : 'Tidak Ready'}
        </p>
    );
}

/** The short specification under the availability: colour and storage. */
export function UnitSpecs({
    product,
    className = '',
}: {
    product: Product;
    className?: string;
}) {
    const { storage, color } = splitVariant(product.variant);

    return (
        <dl className={`text-muted ${className}`}>
            {[
                ['Warna', color],
                ['Penyimpanan', storage],
            ].map(([label, value]) => (
                <div key={label} className="flex flex-wrap gap-x-1">
                    <dt>{label}:</dt>
                    <dd className="font-medium text-ink">{value}</dd>
                </div>
            ))}
        </dl>
    );
}

/** A unit stores both as one string, for example "128 GB · Black". */
function splitVariant(variant: string): { storage: string; color: string } {
    const [storage, ...rest] = variant.split(' · ');

    return { storage: storage || '-', color: rest.join(' · ') || '-' };
}
