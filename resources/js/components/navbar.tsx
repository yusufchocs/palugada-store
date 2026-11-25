import dashboard from '@/actions/App/Http/Controllers/Admin/DashboardController';
import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import home from '@/actions/App/Http/Controllers/HomeController';
import { button } from '@/components/button-styles';
import Icon from '@/components/icon';
import logo from '@/images/design/logo.jpg';
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function Navbar() {
    const page = usePage();
    const { admin } = page.props.auth;
    const [menuOpen, setMenuOpen] = useState(false);

    const links = [
        {
            label: 'Beranda',
            href: home.url(),
            active: page.component === 'home',
        },
        {
            label: 'Katalog',
            href: catalogIndex.url(),
            active: page.component.startsWith('products/'),
        },
        { label: 'Lokasi Toko', href: `${home.url()}#lokasi`, active: false },
    ];

    return (
        <header className="sticky top-0 z-50 border-b border-border bg-white/80 backdrop-blur-xl">
            <div className="relative mx-auto flex h-13 max-w-[1200px] items-center justify-between gap-4 px-4 sm:px-6">
                <Link href={home.url()} className="flex items-center gap-2.5">
                    <img
                        src={logo}
                        alt=""
                        className="h-7 w-7 rounded-full object-cover"
                    />
                    <span className="text-xl font-semibold text-ink">
                        PaluGada
                    </span>
                </Link>

                <nav
                    aria-label="Navigasi utama"
                    className="absolute left-1/2 hidden -translate-x-1/2 gap-8 text-sm md:flex"
                >
                    {links.map((link) => (
                        <Link
                            key={link.label}
                            href={link.href}
                            aria-current={link.active ? 'page' : undefined}
                            className={
                                link.active
                                    ? 'font-semibold text-ink'
                                    : 'font-medium text-muted hover:text-ink'
                            }
                        >
                            {link.label}
                        </Link>
                    ))}
                </nav>

                <div className="flex items-center gap-3">
                    {/* Only a signed in admin sees this; buyers have no accounts. */}
                    {admin && (
                        <Link
                            href={dashboard.url()}
                            className={button('secondary')}
                        >
                            Dashboard
                        </Link>
                    )}
                    <button
                        type="button"
                        onClick={() => setMenuOpen((open) => !open)}
                        aria-expanded={menuOpen}
                        aria-controls="menu-mobile"
                        aria-label={menuOpen ? 'Tutup menu' : 'Buka menu'}
                        className="-mr-2 rounded-full p-2 text-ink hover:bg-canvas md:hidden"
                    >
                        <Icon name={menuOpen ? 'close' : 'menu'} />
                    </button>
                </div>
            </div>

            {menuOpen && (
                <nav
                    id="menu-mobile"
                    aria-label="Navigasi utama"
                    className="h-[calc(100dvh-52px)] bg-white px-4 pt-2 md:hidden"
                >
                    {links.map((link) => (
                        <Link
                            key={link.label}
                            href={link.href}
                            onClick={() => setMenuOpen(false)}
                            className="flex items-center justify-between border-b border-border py-4 text-2xl font-semibold text-ink"
                        >
                            {link.label}
                            <Icon
                                name="chevron-right"
                                className="h-5 w-5 text-muted"
                            />
                        </Link>
                    ))}
                </nav>
            )}
        </header>
    );
}
