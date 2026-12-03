import { index } from '@/actions/App/Http/Controllers/CatalogController';
import { button } from '@/components/button-styles';
import EmptyState from '@/components/empty-state';
import { fieldClass } from '@/components/form-field';
import Icon from '@/components/icon';
import Pagination from '@/components/pagination';
import ProductCard from '@/components/product-card';
import StorefrontLayout from '@/layouts/storefront-layout';
import type { CatalogBrand, Paginated, Product, SelectOption } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

type CatalogFilters = {
    category: string | null;
    brand: string | null;
    storage: string | null;
    search: string | null;
    ready: boolean;
};

/** How long to wait after the last keystroke before searching. */
const SEARCH_DELAY = 350;

type Chip = { label: string; value: string };

/** One row of pill filters; the picked pill glides to its new place. */
function FilterChips({
    label,
    chips,
    picked,
    transitionName,
    onPick,
}: {
    label: string;
    chips: Chip[];
    picked: string;
    transitionName: string;
    onPick: (value: string) => void;
}) {
    return (
        <div
            role="group"
            aria-label={label}
            className="-mx-4 mt-3 flex [scrollbar-width:none] gap-2 overflow-x-auto px-4 pb-1"
        >
            {chips.map((chip) => {
                const active = picked === chip.value;

                return (
                    <button
                        key={chip.value}
                        type="button"
                        aria-pressed={active}
                        onClick={() => onPick(chip.value)}
                        className="relative isolate h-9 shrink-0 rounded-full px-4 text-sm font-semibold transition-transform active:scale-95"
                    >
                        <span className="absolute inset-0 -z-10 rounded-full border border-border-input bg-white" />
                        {active && (
                            <span
                                style={{ viewTransitionName: transitionName }}
                                className="absolute inset-0 -z-10 rounded-full bg-primary"
                            />
                        )}
                        <span
                            style={
                                active
                                    ? {
                                          viewTransitionName: `${transitionName}-label`,
                                      }
                                    : undefined
                            }
                            className={active ? 'text-white' : 'text-ink'}
                        >
                            {chip.label}
                        </span>
                    </button>
                );
            })}
        </div>
    );
}

export default function CatalogIndex({
    products,
    categories,
    brands,
    storageOptions,
    filters,
}: {
    products: Paginated<Product>;
    categories: SelectOption[];
    brands: CatalogBrand[];
    storageOptions: string[];
    filters: CatalogFilters;
}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [loading, setLoading] = useState(false);
    const typing = useRef<number>(undefined);

    useEffect(() => () => window.clearTimeout(typing.current), []);

    function applyFilters(next: Record<string, string>) {
        window.clearTimeout(typing.current);

        const query = {
            category: filters.category ?? '',
            brand: filters.brand ?? '',
            storage: filters.storage ?? '',
            search,
            ready: filters.ready ? '1' : '',
            ...next,
        };

        router.get(
            index.url(),
            // Empty filters stay out of the address bar.
            Object.fromEntries(
                Object.entries(query).filter(([, value]) => value !== ''),
            ),
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                // The grid rearranges with a transition; typing stays instant.
                viewTransition: !('search' in next),
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    }

    function type(value: string) {
        setSearch(value);
        window.clearTimeout(typing.current);
        typing.current = window.setTimeout(
            () => applyFilters({ search: value }),
            SEARCH_DELAY,
        );
    }

    const brandChips = [
        { label: 'Semua', value: '' },
        { label: 'Semua Android', value: 'android' },
        ...brands.map((brand) => ({ label: brand.name, value: brand.slug })),
    ];

    const categoryChips = [{ label: 'Semua', value: '' }, ...categories];

    const filtered = Boolean(
        filters.category ||
        filters.brand ||
        filters.storage ||
        filters.search ||
        filters.ready,
    );

    return (
        <StorefrontLayout>
            <Head title="Katalog Produk" />

            <div className="mx-auto max-w-[1200px] px-4 py-10 sm:px-6 md:py-14">
                <p className="text-sm font-semibold text-muted">
                    Katalog Lengkap
                </p>
                <h1 className="mt-2 text-3xl font-semibold tracking-tight text-ink md:text-5xl">
                    Perangkat pilihan, siap menemani.
                </h1>
                <p
                    aria-live="polite"
                    className="mt-3 text-base text-muted md:text-lg"
                >
                    {products.total} unit terinspeksi.
                </p>

                <div className="mt-8 rounded-[18px] bg-canvas p-4">
                    <div className="flex flex-col gap-3 md:flex-row md:items-center">
                        <form
                            role="search"
                            onSubmit={(event) => {
                                event.preventDefault();
                                applyFilters({ search });
                            }}
                            className="relative flex-1"
                        >
                            <Icon
                                name="search"
                                className="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-muted"
                            />
                            <input
                                type="search"
                                value={search}
                                onChange={(event) => type(event.target.value)}
                                placeholder="Cari model, misalnya iPhone 13"
                                aria-label="Cari model"
                                className={`${fieldClass} pl-10`}
                            />
                        </form>

                        <select
                            aria-label="Penyimpanan"
                            value={filters.storage ?? ''}
                            onChange={(event) =>
                                applyFilters({ storage: event.target.value })
                            }
                            className={`${fieldClass} md:w-60`}
                        >
                            <option value="">Semua penyimpanan</option>
                            {storageOptions.map((option) => (
                                <option key={option} value={option}>
                                    {option}
                                </option>
                            ))}
                        </select>

                        <button
                            type="button"
                            role="switch"
                            aria-checked={filters.ready}
                            onClick={() =>
                                applyFilters({
                                    ready: filters.ready ? '' : '1',
                                })
                            }
                            className="flex items-center gap-2.5 self-start py-1 text-sm font-semibold text-ink md:self-auto md:px-2"
                        >
                            <span
                                className={`flex h-6 w-11 rounded-full p-0.5 transition-colors duration-300 ${
                                    filters.ready
                                        ? 'bg-primary'
                                        : 'bg-border-input'
                                }`}
                            >
                                <span
                                    className={`h-5 w-5 rounded-full bg-white shadow transition-transform duration-300 ease-glide ${
                                        filters.ready ? 'translate-x-5' : ''
                                    }`}
                                />
                            </span>
                            Hanya yang ready
                        </button>
                    </div>

                    <FilterChips
                        label="Jenis perangkat"
                        chips={categoryChips}
                        picked={filters.category ?? ''}
                        transitionName="category-chip"
                        // Storage sizes differ per kind of device, so the
                        // picked size starts over.
                        onPick={(category) =>
                            applyFilters({ category, storage: '' })
                        }
                    />

                    <FilterChips
                        label="Brand"
                        chips={brandChips}
                        picked={filters.brand ?? ''}
                        transitionName="brand-chip"
                        onPick={(brand) => applyFilters({ brand })}
                    />
                </div>

                {filtered && (
                    <Link
                        href={index.url()}
                        onClick={() => setSearch('')}
                        className="mt-4 inline-flex animate-fade items-center gap-1.5 text-sm font-semibold text-primary hover:text-primary-hover"
                    >
                        <Icon name="close" className="h-4 w-4" />
                        Hapus semua filter
                    </Link>
                )}

                <div
                    aria-busy={loading}
                    className={`mt-6 transition-opacity duration-200 ${loading ? 'opacity-50' : ''}`}
                >
                    {products.data.length === 0 ? (
                        <EmptyState
                            icon="search"
                            title="Tidak ada unit yang cocok."
                            description="Coba kata kunci lain atau longgarkan pilihan filter."
                        >
                            <Link
                                href={index.url()}
                                onClick={() => setSearch('')}
                                className={button('secondary')}
                            >
                                Hapus filter
                            </Link>
                        </EmptyState>
                    ) : (
                        <div className="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-6 lg:grid-cols-4">
                            {products.data.map((product) => (
                                <ProductCard
                                    key={product.id}
                                    product={product}
                                />
                            ))}
                        </div>
                    )}
                </div>

                {products.last_page > 1 && (
                    <div className="mt-10">
                        <Pagination links={products.links} />
                    </div>
                )}
            </div>
        </StorefrontLayout>
    );
}
