import {
    create,
    destroy,
    edit,
    index,
    toggleFeatured,
} from '@/actions/App/Http/Controllers/Admin/ProductController';
import AdminLayout from '@/layouts/admin-layout';
import type { Paginated, Product, SelectOption } from '@/types';
import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

type Filters = {
    search: string;
    status: string | null;
};

const currency = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

function formatPrice(value: string): string {
    return currency.format(Number(value));
}

export default function ProductIndex({
    products,
    filters,
    statuses,
}: {
    products: Paginated<Product>;
    filters: Filters;
    statuses: SelectOption[];
}) {
    const [search, setSearch] = useState(filters.search);

    function applyFilters(next: Partial<Filters>) {
        router.get(
            index.url(),
            {
                search: next.search ?? search,
                status: next.status ?? filters.status ?? '',
            },
            { preserveState: true, replace: true },
        );
    }

    return (
        <AdminLayout
            title="Manajemen Produk"
            actions={
                <Link
                    href={create.url()}
                    className="rounded-full rounded-md bg-primary px-4 py-2.5 text-sm font-bold text-white transition hover:bg-primary-hover"
                >
                    Tambah Unit
                </Link>
            }
        >
            <Head title="Manajemen Produk" />

            <div className="mb-4 flex flex-wrap gap-3">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        applyFilters({ search });
                    }}
                    className="flex gap-2"
                >
                    <input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Cari model atau IMEI"
                        aria-label="Cari model atau IMEI"
                        className="w-64 rounded-[12px] border border-border-input bg-white px-3 py-2.5 text-sm text-ink outline-none focus:border-primary"
                    />
                    <button
                        type="submit"
                        className="rounded-full border border-border-input px-3 py-2 text-sm font-semibold text-ink transition hover:bg-canvas"
                    >
                        Cari
                    </button>
                </form>

                <select
                    value={filters.status ?? ''}
                    aria-label="Filter status unit"
                    onChange={(event) =>
                        applyFilters({ status: event.target.value })
                    }
                    className="rounded-[12px] border border-border-input bg-white px-3 py-2.5 text-sm text-ink outline-none focus:border-primary"
                >
                    <option value="">Semua status</option>
                    {statuses.map((status) => (
                        <option key={status.value} value={status.value}>
                            {status.label}
                        </option>
                    ))}
                </select>
            </div>

            {products.data.length === 0 ? (
                <p className="rounded-lg border border-dashed border-border p-8 text-center text-sm text-muted">
                    Belum ada unit yang cocok dengan filter ini.
                </p>
            ) : (
                <div className="overflow-x-auto rounded-[24px] border border-border bg-white">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-border text-muted">
                            <tr>
                                <th className="px-4 py-3 font-medium">Unit</th>
                                <th className="px-4 py-3 font-medium">IMEI</th>
                                <th className="px-4 py-3 font-medium">
                                    Harga Jual
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Unggulan
                                </th>
                                <th className="px-4 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {products.data.map((product) => (
                                <tr
                                    key={product.id}
                                    className="border-b border-border last:border-0"
                                >
                                    <td className="px-4 py-3">
                                        <div className="flex items-center gap-3">
                                            {product.image_urls[0] && (
                                                <img
                                                    src={product.image_urls[0]}
                                                    alt=""
                                                    className="h-10 w-10 rounded object-cover"
                                                />
                                            )}
                                            <div>
                                                <p className="font-medium">
                                                    {product.model_name}
                                                </p>
                                                <p className="text-xs text-muted">
                                                    {product.brand?.name} ·{' '}
                                                    {product.variant}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="px-4 py-3 font-mono text-xs">
                                        {product.imei}
                                    </td>
                                    <td className="px-4 py-3">
                                        {formatPrice(product.selling_price)}
                                    </td>
                                    <td className="px-4 py-3">
                                        {
                                            statuses.find(
                                                (status) =>
                                                    status.value ===
                                                    product.status,
                                            )?.label
                                        }
                                    </td>
                                    <td className="px-4 py-3">
                                        <Form
                                            {...toggleFeatured.form.patch(
                                                product.id,
                                            )}
                                            options={{ preserveScroll: true }}
                                        >
                                            <button
                                                type="submit"
                                                aria-pressed={
                                                    product.is_featured
                                                }
                                                aria-label={`Ubah status unggulan ${product.model_name}`}
                                                className={
                                                    product.is_featured
                                                        ? 'rounded-full bg-primary px-3 py-1 text-xs font-bold text-white'
                                                        : 'rounded-full border border-border-input px-3 py-1 text-xs font-semibold text-muted'
                                                }
                                            >
                                                {product.is_featured
                                                    ? 'Unggulan'
                                                    : 'Biasa'}
                                            </button>
                                        </Form>
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex items-center gap-3">
                                            <Link
                                                href={edit.url(product.id)}
                                                className="text-sm font-semibold text-primary hover:text-primary-hover"
                                            >
                                                Ubah
                                            </Link>
                                            <Form
                                                {...destroy.form.delete(
                                                    product.id,
                                                )}
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                                onBefore={() =>
                                                    confirm(
                                                        `Arsipkan unit ${product.model_name}? Unit akan hilang dari katalog.`,
                                                    )
                                                }
                                            >
                                                <button
                                                    type="submit"
                                                    className="text-sm font-semibold text-red-600 hover:underline"
                                                >
                                                    Arsipkan
                                                </button>
                                            </Form>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {products.last_page > 1 && (
                <div className="mt-6 flex flex-wrap gap-2">
                    {products.links.map((link) => (
                        <Link
                            key={link.label}
                            href={link.url ?? '#'}
                            preserveState
                            className={
                                link.active
                                    ? 'rounded-full bg-primary px-3 py-1.5 text-sm font-bold text-white'
                                    : 'rounded-full border border-border-input px-3 py-1.5 text-sm text-ink hover:bg-white'
                            }
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </div>
            )}
        </AdminLayout>
    );
}
