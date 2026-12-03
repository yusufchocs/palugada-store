import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import home from '@/actions/App/Http/Controllers/HomeController';
import { button } from '@/components/button-styles';
import Icon from '@/components/icon';
import { useScrolledPast } from '@/hooks/use-scrolled-past';
import logo from '@/images/design/logo.jpg';
import { accountHome } from '@/lib/account';
import { scrollToId } from '@/lib/motion';
import { login } from '@/routes';
import { index as cartIndex } from '@/routes/cart';
import { Link, usePage } from '@inertiajs/react';
import {
    useEffect,
    useLayoutEffect,
    useRef,
    useState,
    type MouseEvent,
} from 'react';

/** Frosted glass: what scrolls underneath shows through, softly blurred. */
const glass =
    'border border-white/70 bg-white/65 ring-1 ring-black/5 backdrop-blur-xl backdrop-saturate-150';

/** Whether the store location section has reached the top part of the screen. */
function useAtLocationSection(enabled: boolean): boolean {
    const [reached, setReached] = useState(false);

    useEffect(() => {
        const section = enabled ? document.getElementById('lokasi') : null;

        if (!section) {
            return;
        }

        const observer = new IntersectionObserver(
            ([entry]) => setReached(entry.isIntersecting),
            // Only a band across the upper middle of the screen counts.
            { rootMargin: '-30% 0px -55% 0px' },
        );

        observer.observe(section);

        return () => observer.disconnect();
    }, [enabled]);

    return enabled && reached;
}

export default function Navbar() {
    const page = usePage();
    const { user } = page.props.auth;
    const isBuyer = user?.role === 'BUYER';
    const accountLink = user
        ? accountHome(user.role)
        : { label: 'Masuk', href: login.url() };
    const [menuOpen, setMenuOpen] = useState(false);
    const scrolled = useScrolledPast(8);
    const onHome = page.component === 'home';
    const atLocation = useAtLocationSection(onHome);

    const links = [
        {
            label: 'Beranda',
            href: home.url(),
            active: onHome && !atLocation,
        },
        {
            label: 'Katalog',
            href: catalogIndex.url(),
            active: page.component.startsWith('products/'),
        },
        {
            label: 'Lokasi Toko',
            href: `${home.url()}#lokasi`,
            active: atLocation,
        },
    ];

    // One highlight rests under the current section and slides to whichever
    // link the pointer or keyboard is on.
    const [pointed, setPointed] = useState<number | null>(null);
    const [highlight, setHighlight] = useState<{
        left: number;
        width: number;
    } | null>(null);
    const items = useRef<(HTMLAnchorElement | null)[]>([]);
    const target = pointed ?? links.findIndex((link) => link.active);

    useLayoutEffect(() => {
        function measure() {
            const item = items.current[target];

            setHighlight(
                item
                    ? { left: item.offsetLeft, width: item.offsetWidth }
                    : null,
            );
        }

        measure();
        window.addEventListener('resize', measure);
        // The web font changes the link widths once it arrives.
        void document.fonts?.ready.then(measure);

        return () => window.removeEventListener('resize', measure);
    }, [target]);

    /** On the home page the links glide there instead of reloading it. */
    function follow(event: MouseEvent, href: string) {
        setMenuOpen(false);

        if (href.endsWith('#lokasi') && onHome && scrollToId('lokasi')) {
            event.preventDefault();
        }
    }

    return (
        <header
            style={{ viewTransitionName: 'site-header' }}
            className="pointer-events-none sticky top-0 z-50 h-[76px] px-3 pt-3"
        >
            <div
                className={`pointer-events-auto relative mx-auto flex h-16 max-w-[1000px] items-center justify-between gap-3 rounded-full pr-3 pl-3.5 transition-all duration-300 ease-glide ${glass} ${
                    scrolled || menuOpen
                        ? 'bg-white/75 shadow-[0_14px_34px_rgba(0,0,0,0.12)]'
                        : 'shadow-[0_6px_20px_rgba(0,0,0,0.05)]'
                }`}
            >
                <Link
                    href={home.url()}
                    className="group flex items-center gap-3"
                >
                    <img
                        src={logo}
                        alt=""
                        className="h-9 w-9 rounded-full object-cover transition-[rotate,scale] duration-500 ease-glide group-hover:scale-105 group-hover:rotate-[20deg]"
                    />
                    <span className="text-xl font-semibold tracking-tight text-ink">
                        Palugada
                    </span>
                </Link>

                <nav
                    aria-label="Navigasi utama"
                    onMouseLeave={() => setPointed(null)}
                    className="absolute left-1/2 hidden -translate-x-1/2 items-center gap-1 md:flex lg:gap-2"
                >
                    {highlight && (
                        <span
                            aria-hidden="true"
                            style={{
                                width: highlight.width,
                                translate: `${highlight.left}px 0`,
                            }}
                            className="absolute inset-y-0 left-0 rounded-full bg-ink/[0.07] transition-[translate,width] duration-400 ease-glide"
                        />
                    )}
                    {links.map((link, position) => (
                        <Link
                            key={link.label}
                            ref={(element: HTMLAnchorElement | null) => {
                                items.current[position] = element;
                            }}
                            href={link.href}
                            aria-current={link.active ? 'page' : undefined}
                            onClick={(event) => follow(event, link.href)}
                            onMouseEnter={() => setPointed(position)}
                            onFocus={() => setPointed(position)}
                            onBlur={() => setPointed(null)}
                            className={`relative px-3 py-2.5 text-base font-medium whitespace-nowrap transition-colors lg:px-5 ${
                                link.active
                                    ? 'text-ink'
                                    : 'text-muted hover:text-ink'
                            }`}
                        >
                            {link.label}
                            <span
                                aria-hidden="true"
                                className={`absolute inset-x-0 bottom-1 mx-auto h-[3px] rounded-full bg-primary transition-all duration-300 ease-glide ${
                                    link.active ? 'w-5' : 'w-0'
                                }`}
                            />
                        </Link>
                    ))}
                </nav>

                <div className="flex items-center gap-2">
                    {isBuyer && (
                        <Link
                            href={cartIndex.url()}
                            aria-label={`Keranjang, ${page.props.cartCount} unit`}
                            className="relative rounded-full p-2.5 text-ink transition hover:bg-ink/5 active:scale-90"
                        >
                            <Icon name="cart" />
                            {page.props.cartCount > 0 && (
                                <span
                                    aria-hidden="true"
                                    className="absolute top-0.5 right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-semibold text-white"
                                >
                                    {page.props.cartCount}
                                </span>
                            )}
                        </Link>
                    )}
                    <Link
                        href={accountLink.href}
                        aria-label={accountLink.label}
                        className={`${button(user ? 'secondary' : 'primary')} whitespace-nowrap`}
                    >
                        {isBuyer && (
                            <Icon name="user" className="h-4 w-4 sm:hidden" />
                        )}
                        <span className={isBuyer ? 'hidden sm:inline' : ''}>
                            {accountLink.label}
                        </span>
                    </Link>
                    <button
                        type="button"
                        onClick={() => setMenuOpen((open) => !open)}
                        aria-expanded={menuOpen}
                        aria-controls="menu-mobile"
                        aria-label={menuOpen ? 'Tutup menu' : 'Buka menu'}
                        className="rounded-full p-2.5 text-ink transition hover:bg-ink/5 active:scale-90 md:hidden"
                    >
                        <Icon name={menuOpen ? 'close' : 'menu'} />
                    </button>
                </div>
            </div>

            {menuOpen && (
                <nav
                    id="menu-mobile"
                    aria-label="Navigasi utama"
                    className={`pointer-events-auto mx-auto mt-2 max-w-[1000px] animate-pop rounded-[24px] p-2 shadow-[0_18px_40px_rgba(0,0,0,0.14)] md:hidden ${glass} bg-white/90`}
                >
                    {links.map((link, position) => (
                        <Link
                            key={link.label}
                            href={link.href}
                            aria-current={link.active ? 'page' : undefined}
                            onClick={(event) => follow(event, link.href)}
                            style={{ animationDelay: `${position * 60}ms` }}
                            className={`flex animate-rise items-center justify-between rounded-[16px] px-4 py-3.5 text-lg font-semibold text-ink ${
                                link.active ? 'bg-ink/[0.07]' : ''
                            }`}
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
