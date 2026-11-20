import dashboard from '@/actions/App/Http/Controllers/Admin/DashboardController';
import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import { show as checkoutShow } from '@/actions/App/Http/Controllers/CheckoutController';
import home from '@/actions/App/Http/Controllers/HomeController';
import logoMark from '@/images/logo-mark.jpg';
import { login, logout, register } from '@/routes';
import { Form, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

const primaryButton =
    'rounded-full bg-primary px-5 py-2.5 text-sm font-bold text-white transition hover:bg-primary-hover';
const outlineButton =
    'rounded-full border border-border-input px-5 py-2.5 text-sm font-bold text-ink transition hover:bg-canvas';

export default function Navbar() {
    const { user, admin } = usePage().props.auth;
    const [menuOpen, setMenuOpen] = useState(false);

    const links = [
        { label: 'Beranda', href: home.url() },
        { label: 'Katalog', href: catalogIndex.url() },
        { label: 'Lokasi Toko', href: `${home.url()}#lokasi` },
    ];

    return (
        <header className="sticky top-0 z-20 border-b border-border bg-surface/90 backdrop-blur">
            <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 md:py-4">
                <Link
                    href={home.url()}
                    className="flex items-center gap-2.5 leading-tight"
                >
                    <img
                        src={logoMark}
                        alt=""
                        className="h-9 w-9 rounded-full object-cover"
                    />
                    <span className="text-lg font-black text-ink">
                        PaluGada
                    </span>
                </Link>

                <nav
                    aria-label="Navigasi utama"
                    className="hidden items-center gap-7 text-sm font-medium text-ink md:flex"
                >
                    {links.map((link) => (
                        <Link
                            key={link.label}
                            href={link.href}
                            className="hover:text-primary"
                        >
                            {link.label}
                        </Link>
                    ))}
                </nav>

                <div className="flex items-center gap-2 md:gap-3">
                    {admin && (
                        <Link
                            href={dashboard.url()}
                            className="hidden px-2 text-sm font-bold text-primary hover:text-primary-hover md:inline"
                        >
                            Dashboard Admin
                        </Link>
                    )}

                    {user ? (
                        <>
                            <Link
                                href={checkoutShow.url()}
                                aria-label="Keranjang"
                                className="rounded-full border border-primary/40 p-2.5 text-primary transition hover:bg-primary hover:text-white"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth={2}
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    aria-hidden="true"
                                    className="h-5 w-5"
                                >
                                    <circle cx="9" cy="21" r="1" />
                                    <circle cx="20" cy="21" r="1" />
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                                </svg>
                            </Link>
                            <Form
                                {...logout.form()}
                                className="hidden md:block"
                            >
                                <button type="submit" className={primaryButton}>
                                    Keluar
                                </button>
                            </Form>
                        </>
                    ) : (
                        <>
                            <Link href={login.url()} className={outlineButton}>
                                Masuk
                            </Link>
                            <Link
                                href={register.url()}
                                className={`${primaryButton} hidden md:inline-block`}
                            >
                                Daftar
                            </Link>
                        </>
                    )}

                    <button
                        type="button"
                        onClick={() => setMenuOpen((open) => !open)}
                        aria-expanded={menuOpen}
                        aria-controls="menu-mobile"
                        aria-label={menuOpen ? 'Tutup menu' : 'Buka menu'}
                        className="rounded-full border border-border-input p-2.5 text-ink transition hover:bg-canvas md:hidden"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth={2}
                            strokeLinecap="round"
                            aria-hidden="true"
                            className="h-5 w-5"
                        >
                            {menuOpen ? (
                                <path d="M6 6l12 12M18 6L6 18" />
                            ) : (
                                <path d="M4 7h16M4 12h16M4 17h16" />
                            )}
                        </svg>
                    </button>
                </div>
            </div>

            {menuOpen && (
                <div
                    id="menu-mobile"
                    className="border-t border-border bg-surface px-4 pt-2 pb-4 sm:px-6 md:hidden"
                >
                    <nav
                        aria-label="Navigasi utama"
                        className="flex flex-col text-base font-semibold text-ink"
                    >
                        {links.map((link) => (
                            <Link
                                key={link.label}
                                href={link.href}
                                onClick={() => setMenuOpen(false)}
                                className="border-b border-border py-3 hover:text-primary"
                            >
                                {link.label}
                            </Link>
                        ))}
                    </nav>

                    <div className="mt-4 flex flex-col gap-2 text-center">
                        {user ? (
                            <Form {...logout.form()}>
                                <button
                                    type="submit"
                                    className={`${primaryButton} w-full`}
                                >
                                    Keluar
                                </button>
                            </Form>
                        ) : (
                            <>
                                <Link
                                    href={login.url()}
                                    className={outlineButton}
                                >
                                    Masuk
                                </Link>
                                <Link
                                    href={register.url()}
                                    className={primaryButton}
                                >
                                    Daftar
                                </Link>
                            </>
                        )}
                        {admin && (
                            <Link
                                href={dashboard.url()}
                                className="py-2 text-sm font-bold text-primary hover:text-primary-hover"
                            >
                                Dashboard Admin
                            </Link>
                        )}
                    </div>
                </div>
            )}
        </header>
    );
}
