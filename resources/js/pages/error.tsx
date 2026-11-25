import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import home from '@/actions/App/Http/Controllers/HomeController';
import { button } from '@/components/button-styles';
import Icon, { type IconName } from '@/components/icon';
import logo from '@/images/design/logo.jpg';
import { Head, Link } from '@inertiajs/react';

type ErrorCopy = { icon: IconName; title: string; description: string };

const copies: Record<number, ErrorCopy> = {
    403: {
        icon: 'lock',
        title: 'Akses ditolak',
        description: 'Anda tidak punya izin membuka halaman ini.',
    },
    404: {
        icon: 'search',
        title: 'Halaman tidak ditemukan',
        description:
            'Unit ini mungkin sudah dibooking pembeli lain, atau tautannya salah.',
    },
    419: {
        icon: 'clock',
        title: 'Sesi berakhir',
        description: 'Halaman terlalu lama terbuka. Muat ulang lalu coba lagi.',
    },
    500: {
        icon: 'alert',
        title: 'Terjadi kesalahan di server',
        description: 'Coba lagi beberapa saat lagi.',
    },
    503: {
        icon: 'wrench',
        title: 'Sedang dalam perbaikan',
        description: 'Toko akan segera kembali. Coba lagi sebentar lagi.',
    },
};

/**
 * Rendered for failed requests. It cannot rely on shared props: an unknown
 * address never reaches the middleware that provides them.
 */
export default function ErrorPage({ status }: { status: number }) {
    const copy = copies[status] ?? copies[500];

    return (
        <div className="flex min-h-screen flex-col bg-white text-ink">
            <Head title={copy.title} />

            <header className="mx-auto w-full max-w-[1200px] px-4 py-4 sm:px-6">
                <Link
                    href={home.url()}
                    className="inline-flex items-center gap-2.5"
                >
                    <img
                        src={logo}
                        alt=""
                        className="h-7 w-7 rounded-full object-cover"
                    />
                    <span className="text-xl font-semibold">PaluGada</span>
                </Link>
            </header>

            <main className="flex flex-1 flex-col items-center justify-center px-4 pb-20 text-center">
                <span className="flex h-16 w-16 items-center justify-center rounded-full bg-canvas text-muted">
                    <Icon name={copy.icon} className="h-6 w-6" />
                </span>
                <p className="mt-4 text-sm font-medium text-muted">
                    Error {status}
                </p>
                <h1 className="mt-3 text-3xl font-semibold tracking-tight md:text-5xl">
                    {copy.title}
                </h1>
                <p className="mt-4 max-w-md text-base text-muted">
                    {copy.description}
                </p>
                <div className="mt-6 flex flex-wrap justify-center gap-3">
                    <Link
                        href={catalogIndex.url()}
                        className={button('primary', 'large')}
                    >
                        Lihat Katalog
                    </Link>
                    <Link
                        href={home.url()}
                        className={button('secondary', 'large')}
                    >
                        Ke Beranda
                    </Link>
                </div>
            </main>
        </div>
    );
}
