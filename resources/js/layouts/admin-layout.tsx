import { destroy } from '@/actions/App/Http/Controllers/Admin/Auth/AuthenticatedSessionController';
import dashboard from '@/actions/App/Http/Controllers/Admin/DashboardController';
import { index as productsIndex } from '@/actions/App/Http/Controllers/Admin/ProductController';
import home from '@/actions/App/Http/Controllers/HomeController';
import { button } from '@/components/button-styles';
import Icon, { type IconName } from '@/components/icon';
import Toast from '@/components/toast';
import logo from '@/images/design/logo.jpg';
import { Form, Link, usePage } from '@inertiajs/react';
import { useState, type PropsWithChildren, type ReactNode } from 'react';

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
    // Each response brings a new flash object, so a repeated message such as
    // booking the same unit twice is announced again.
    const [announcement, setAnnouncement] = useState({
        source: page.props.flash,
        count: 0,
    });

    if (announcement.source !== page.props.flash) {
        setAnnouncement({
            source: page.props.flash,
            count: announcement.count + 1,
        });
    }
    const currentUrl = page.url;

    const navigation: Array<{ label: string; href: string; icon: IconName }> = [
        { label: 'Dashboard', href: dashboard.url(), icon: 'grid' },
        { label: 'Produk', href: productsIndex.url(), icon: 'box' },
    ];

    const brand = (
        <Link href={dashboard.url()} className="flex items-center gap-2.5">
            <img
                src={logo}
                alt=""
                className="h-8 w-8 rounded-full object-cover"
            />
            <span>
                <span className="block text-base font-semibold text-ink">
                    Palugada
                </span>
                <span className="block text-xs text-muted">Admin Portal</span>
            </span>
        </Link>
    );

    return (
        <div className="flex min-h-screen flex-col bg-white text-ink md:flex-row">
            <aside className="sticky top-0 hidden h-screen w-64 shrink-0 flex-col border-r border-border bg-canvas p-4 md:flex">
                <div className="px-2 py-2">{brand}</div>

                <nav
                    aria-label="Menu admin"
                    className="mt-6 flex flex-col gap-1"
                >
                    {navigation.map((item) => {
                        const active = currentUrl.startsWith(item.href);

                        return (
                            <Link
                                key={item.href}
                                href={item.href}
                                prefetch
                                aria-current={active ? 'page' : undefined}
                                style={
                                    active
                                        ? { viewTransitionName: 'admin-menu' }
                                        : undefined
                                }
                                className={`flex items-center gap-3 rounded-[12px] border px-3 py-2 text-sm transition-colors ${
                                    active
                                        ? 'border-border bg-white font-semibold text-ink'
                                        : 'border-transparent font-medium text-muted hover:bg-white/60 hover:text-ink'
                                }`}
                            >
                                <Icon name={item.icon} />
                                {item.label}
                            </Link>
                        );
                    })}
                </nav>

                <div className="mt-auto border-t border-border-input px-2 pt-4">
                    {admin && (
                        <>
                            <p className="truncate text-sm font-semibold text-ink">
                                {admin.name}
                            </p>
                            <p className="truncate text-xs text-muted">
                                {admin.email}
                            </p>
                        </>
                    )}
                    <Link
                        href={home.url()}
                        className="my-3 inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:text-primary-hover"
                    >
                        Lihat Toko
                        <Icon name="external" className="h-4 w-4" />
                    </Link>
                    <Form {...destroy.form.post()}>
                        <button
                            type="submit"
                            className={`${button('secondary')} w-full`}
                        >
                            Keluar
                        </button>
                    </Form>
                </div>
            </aside>

            <div className="min-w-0 flex-1">
                <header className="border-b border-border bg-canvas md:hidden">
                    <div className="flex items-center justify-between gap-4 px-4 py-3">
                        {brand}
                        <Form {...destroy.form.post()}>
                            <button
                                type="submit"
                                className={button('secondary')}
                            >
                                Keluar
                            </button>
                        </Form>
                    </div>
                    <nav
                        aria-label="Menu admin"
                        className="flex gap-1 overflow-x-auto px-3 pb-2 text-sm"
                    >
                        {navigation.map((item) => {
                            const active = currentUrl.startsWith(item.href);

                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    aria-current={active ? 'page' : undefined}
                                    className={`flex items-center gap-2 rounded-full border px-4 py-1.5 whitespace-nowrap ${
                                        active
                                            ? 'border-border bg-white font-semibold text-ink'
                                            : 'border-transparent font-medium text-muted'
                                    }`}
                                >
                                    <Icon
                                        name={item.icon}
                                        className="h-4 w-4"
                                    />
                                    {item.label}
                                </Link>
                            );
                        })}
                        <Link
                            href={home.url()}
                            className="ml-auto px-2 py-1.5 font-semibold whitespace-nowrap text-primary"
                        >
                            Lihat Toko
                        </Link>
                    </nav>
                </header>

                <main className="mx-auto max-w-6xl px-4 py-6 sm:px-10 md:py-10">
                    <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                        <h1 className="text-2xl font-semibold tracking-tight text-ink md:text-4xl">
                            {title}
                        </h1>
                        {actions}
                    </div>

                    {children}
                </main>

                {flash && <Toast key={announcement.count} message={flash} />}
            </div>
        </div>
    );
}
