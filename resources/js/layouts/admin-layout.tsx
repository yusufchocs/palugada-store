import { destroy } from '@/actions/App/Http/Controllers/Admin/Auth/AuthenticatedSessionController';
import dashboard from '@/actions/App/Http/Controllers/Admin/DashboardController';
import { index as ordersIndex } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { index as productsIndex } from '@/actions/App/Http/Controllers/Admin/ProductController';
import home from '@/actions/App/Http/Controllers/HomeController';
import logoMark from '@/images/logo-mark.jpg';
import { Form, Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren, ReactNode } from 'react';

type AdminLayoutProps = PropsWithChildren<{
    title: string;
    actions?: ReactNode;
}>;

export default function AdminLayout({
    title,
    actions,
    children,
}: AdminLayoutProps) {
    const page = usePage();
    const admin = page.props.auth.admin;
    const flash = page.props.flash?.status ?? null;
    const currentUrl = page.url;

    const navigation = [
        { label: 'Dashboard', href: dashboard.url() },
        { label: 'Produk', href: productsIndex.url() },
        { label: 'Pesanan', href: ordersIndex.url() },
    ];

    return (
        <div className="flex min-h-screen bg-canvas text-ink">
            <aside className="hidden w-64 shrink-0 flex-col border-r border-border bg-white md:flex">
                <Link
                    href={dashboard.url()}
                    className="flex items-center gap-2.5 border-b border-border px-6 py-5"
                >
                    <img
                        src={logoMark}
                        alt=""
                        className="h-9 w-9 rounded-full object-cover"
                    />
                    <span>
                        <span className="block text-base font-black text-ink">
                            PaluGada
                        </span>
                        <span className="block text-[11px] font-bold text-primary uppercase">
                            Admin Portal
                        </span>
                    </span>
                </Link>

                <nav
                    aria-label="Menu admin"
                    className="flex flex-col gap-1 p-4"
                >
                    {navigation.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            prefetch
                            aria-current={
                                currentUrl.startsWith(item.href)
                                    ? 'page'
                                    : undefined
                            }
                            className={
                                currentUrl.startsWith(item.href)
                                    ? 'rounded-[12px] bg-primary px-4 py-2.5 text-sm font-bold text-white'
                                    : 'rounded-[12px] px-4 py-2.5 text-sm font-semibold text-ink hover:bg-canvas'
                            }
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>

                <div className="mt-auto border-t border-border p-4">
                    {admin && (
                        <div className="mb-3">
                            <p className="truncate text-sm font-semibold text-ink">
                                {admin.name}
                            </p>
                            <p className="truncate text-xs text-muted">
                                {admin.email}
                            </p>
                        </div>
                    )}
                    <Link
                        href={home.url()}
                        className="mb-2 block rounded-full px-4 py-2 text-center text-sm font-bold text-primary transition hover:bg-primary-tint"
                    >
                        Lihat Toko
                    </Link>
                    <Form {...destroy.form.post()}>
                        <button
                            type="submit"
                            className="w-full rounded-full border border-border-input px-4 py-2 text-sm font-bold text-ink transition hover:bg-canvas"
                        >
                            Keluar
                        </button>
                    </Form>
                </div>
            </aside>

            <div className="min-w-0 flex-1">
                <header className="border-b border-border bg-white md:hidden">
                    <div className="flex items-center justify-between gap-4 px-4 py-3">
                        <Link
                            href={dashboard.url()}
                            className="flex items-center gap-2"
                        >
                            <img
                                src={logoMark}
                                alt=""
                                className="h-8 w-8 rounded-full object-cover"
                            />
                            <span className="text-sm font-black text-ink">
                                PaluGada Admin
                            </span>
                        </Link>
                        <Form {...destroy.form.post()}>
                            <button
                                type="submit"
                                className="rounded-full border border-border-input px-4 py-1.5 text-xs font-bold text-ink transition hover:bg-canvas"
                            >
                                Keluar
                            </button>
                        </Form>
                    </div>
                    <nav
                        aria-label="Menu admin"
                        className="flex gap-1 overflow-x-auto px-3 pb-2 text-sm"
                    >
                        {navigation.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                aria-current={
                                    currentUrl.startsWith(item.href)
                                        ? 'page'
                                        : undefined
                                }
                                className={
                                    currentUrl.startsWith(item.href)
                                        ? 'rounded-full bg-primary px-4 py-1.5 font-bold whitespace-nowrap text-white'
                                        : 'rounded-full px-4 py-1.5 font-semibold whitespace-nowrap text-muted hover:bg-canvas'
                                }
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                </header>

                <main className="mx-auto max-w-6xl px-4 py-6 sm:px-6 md:py-8">
                    <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                        <h1 className="text-2xl font-bold tracking-tight text-ink">
                            {title}
                        </h1>
                        {actions}
                    </div>

                    {flash && (
                        <div
                            role="status"
                            className="mb-6 rounded-[16px] border border-primary/20 bg-primary-tint px-4 py-3 text-sm text-ink"
                        >
                            {flash}
                        </div>
                    )}

                    {children}
                </main>
            </div>
        </div>
    );
}
