import { formatRupiah } from '@/lib/format';
import {
    create,
    edit,
    index,
    toggleFeatured,
    updateStatus,
} from '@/actions/App/Http/Controllers/Admin/ProductController';
import ArchiveUnitDialog from '@/components/archive-unit-dialog';
import DeleteUnitDialog from '@/components/delete-unit-dialog';
import { button } from '@/components/button-styles';
import EmptyState from '@/components/empty-state';
import { fieldClass } from '@/components/form-field';
import Pagination from '@/components/pagination';
import imageIcon from '@/images/design/image.svg';
import AdminLayout from '@/layouts/admin-layout';
import { categoryLabel } from '@/lib/category';
import type { Paginated, Product, SelectOption } from '@/types';
import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

type Filters = {
    search: string;
    status: string | null;
};

const cell = 'px-3 py-3';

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
                <Link href={create.url()} className={button('primary')}>
                    Tambah Unit +
                </Link>
            }
        >
            <Head title="Manajemen Produk" />

            <div className="mb-6 flex flex-col gap-3 sm:flex-row">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        applyFilters({ search });
                    }}
                    className="flex flex-1 gap-2"
                >
                    <input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Cari model atau IMEI"
                        aria-label="Cari model atau IMEI"
                        className={fieldClass}
                    />
                    <button
                        type="submit"
                        className={`${button('secondary')} self-center`}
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
                    className={`${fieldClass} sm:w-52`}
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
                <EmptyState
                    icon="box"
                    title="Belum ada unit yang cocok dengan filter ini."
                    description="Ubah kata kunci atau pilih status lain."
                />
            ) : (
                <div className="overflow-x-auto rounded-[18px] border border-border">
                    {/* Only the Unit column wraps and Arsipkan/Hapus are stacked,
                        so the whole table fits a 1366 px laptop screen. */}
                    <table className="w-full text-left text-sm whitespace-nowrap">
                        <thead className="bg-canvas text-muted">
                            <tr>
                                {[
                                    'Unit',
                                    'Harga',
                                    'IMEI / No. Seri',
                                    'Status',
                                    'Unggulan',
                                    'Aksi',
                                ].map((heading) => (
                                    <th
                                        key={heading}
                                        className={`${cell} font-semibold`}
                                    >
                                        {heading}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {products.data.map((product) => (
                                <tr
                                    key={product.id}
                                    className="transition-colors hover:bg-canvas/60"
                                >
                                    <td className={`${cell} whitespace-normal`}>
                                        <div className="flex items-center gap-3">
                                            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-[10px] bg-canvas">
                                                <img
                                                    src={
                                                        product.image_urls[0] ??
                                                        imageIcon
                                                    }
                                                    alt=""
                                                    className={
                                                        product.image_urls[0]
                                                            ? 'h-full w-full object-contain'
                                                            : 'h-4 w-4'
                                                    }
                                                />
                                            </span>
                                            <div>
                                                <p className="font-semibold">
                                                    {product.name}
                                                </p>
                                                <p className="text-xs text-muted">
                                                    {
                                                        categoryLabel[
                                                            product.category
                                                        ]
                                                    }{' '}
                                                    · {product.brand?.name} ·{' '}
                                                    {product.variant}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td className={cell}>
                                        {product.price === null ? (
                                            <span className="font-semibold text-danger">
                                                Belum diisi
                                            </span>
                                        ) : (
                                            formatRupiah(product.price)
                                        )}
                                    </td>
                                    <td className={cell}>{product.imei}</td>
                                    <td className={cell}>
                                        {/* Choosing "Booking" here is how a unit gets booked. */}
                                        <select
                                            value={product.status}
                                            aria-label={`Status ${product.name} ${product.variant}`}
                                            onChange={(event) =>
                                                router.patch(
                                                    updateStatus.url(
                                                        product.id,
                                                    ),
                                                    {
                                                        status: event.target
                                                            .value,
                                                    },
                                                    { preserveScroll: true },
                                                )
                                            }
                                            className={`${fieldClass} min-w-32 py-1.5`}
                                        >
                                            {statuses.map((status) => (
                                                <option
                                                    key={status.value}
                                                    value={status.value}
                                                >
                                                    {status.label}
                                                </option>
                                            ))}
                                        </select>
                                    </td>
                                    <td className={cell}>
                                        <Form
                                            {...toggleFeatured.form.patch(
                                                product.id,
                                            )}
                                            options={{ preserveScroll: true }}
                                        >
                                            <button
                                                type="submit"
                                                role="switch"
                                                disabled={
                                                    product.status === 'SOLD' &&
                                                    !product.is_featured
                                                }
                                                aria-checked={
                                                    product.is_featured
                                                }
                                                aria-label={`Unggulan ${product.name}`}
                                                className="flex items-center gap-2 disabled:cursor-not-allowed disabled:opacity-50"
                                            >
                                                <span
                                                    className={`flex h-5 w-9 rounded-full p-0.5 transition ${
                                                        product.is_featured
                                                            ? 'justify-end bg-primary'
                                                            : 'justify-start bg-border-input'
                                                    }`}
                                                >
                                                    <span className="h-4 w-4 rounded-full bg-white" />
                                                </span>
                                                <span
                                                    className={
                                                        product.is_featured
                                                            ? 'font-medium'
                                                            : 'text-muted'
                                                    }
                                                >
                                                    {product.is_featured
                                                        ? 'Unggulan'
                                                        : 'Biasa'}
                                                </span>
                                            </button>
                                        </Form>
                                    </td>
                                    <td className={cell}>
                                        <div className="flex items-center gap-3">
                                            <Link
                                                href={edit.url(product.id)}
                                                className={button('secondary')}
                                            >
                                                Ubah
                                            </Link>
                                            <div className="flex flex-col items-start gap-1">
                                                {product.status !== 'SOLD' && (
                                                    <ArchiveUnitDialog
                                                        product={product}
                                                    />
                                                )}
                                                <DeleteUnitDialog
                                                    product={product}
                                                />
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {products.last_page > 1 && (
                <div className="mt-6 flex justify-end">
                    <Pagination links={products.links} />
                </div>
            )}
        </AdminLayout>
    );
}
