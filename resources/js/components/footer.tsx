import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import home from '@/actions/App/Http/Controllers/HomeController';
import instagramIcon from '@/images/design/brand-instagram.svg';
import tiktokIcon from '@/images/design/brand-tiktok.svg';
import whatsappIcon from '@/images/design/brand-whatsapp.svg';
import youtubeIcon from '@/images/design/brand-youtube.svg';
import clockIcon from '@/images/design/footer-clock.svg';
import mailIcon from '@/images/design/footer-mail.svg';
import mapPinIcon from '@/images/design/footer-map-pin.svg';
import logo from '@/images/design/logo.jpg';
import { whatsappUrl } from '@/lib/whatsapp';
import { Link, usePage } from '@inertiajs/react';

export default function Footer({ roomForBar = false }) {
    const { store } = usePage().props;

    const columns = [
        {
            title: 'Belanja',
            links: [
                { label: 'Semua unit', href: catalogIndex.url() },
                {
                    label: 'iPhone',
                    href: catalogIndex.url({ query: { brand: 'apple' } }),
                },
                {
                    label: 'Android',
                    href: catalogIndex.url({ query: { brand: 'android' } }),
                },
            ],
        },
        {
            title: 'Palugada',
            links: [
                { label: 'Beranda', href: home.url() },
                { label: 'Lokasi Toko', href: `${home.url()}#lokasi` },
            ],
        },
    ];

    const details = [
        { icon: clockIcon, text: store.opening_hours },
        ...(store.email ? [{ icon: mailIcon, text: store.email }] : []),
        { icon: mapPinIcon, text: store.address },
    ];

    const socials = [
        { label: 'YouTube', icon: youtubeIcon, href: store.youtube },
        { label: 'TikTok', icon: tiktokIcon, href: store.tiktok },
        { label: 'Instagram', icon: instagramIcon, href: store.instagram },
        {
            label: 'WhatsApp',
            icon: whatsappIcon,
            href: whatsappUrl(store.whatsapp),
        },
    ];

    return (
        <footer
            className={`rounded-t-[32px] border-t border-border bg-canvas px-4 pt-12 sm:px-6 md:rounded-t-[56px] md:pt-16 ${
                roomForBar ? 'pb-24' : 'pb-8'
            }`}
        >
            <div className="mx-auto flex max-w-[1200px] flex-col items-center gap-10 md:gap-12">
                <div className="flex flex-col items-center gap-2.5 text-center">
                    <img
                        src={logo}
                        alt=""
                        className="h-11 w-11 rounded-full object-cover"
                    />
                    <p className="text-2xl font-bold tracking-wider text-primary">
                        PALUGADA
                    </p>
                    <p className="text-sm text-muted">
                        Unit terverifikasi, layanan terpercaya.
                    </p>
                </div>

                <div className="grid w-full grid-cols-2 gap-8 md:grid-cols-3 lg:w-auto lg:grid-cols-[180px_180px_300px] lg:gap-24">
                    {columns.map((column) => (
                        <div key={column.title}>
                            <p className="text-base font-semibold text-ink">
                                {column.title}
                            </p>
                            <ul className="mt-3 space-y-3">
                                {column.links.map((link) => (
                                    <li key={link.label}>
                                        <Link
                                            href={link.href}
                                            className="text-sm font-medium text-muted hover:text-ink"
                                        >
                                            {link.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                    <div className="col-span-2 md:col-span-1">
                        <p className="text-base font-semibold text-ink">
                            Informasi toko
                        </p>
                        <ul className="mt-3 space-y-3">
                            {details.map((detail) => (
                                <li
                                    key={detail.text}
                                    className="flex items-start gap-2.5 text-sm font-medium text-muted"
                                >
                                    <img
                                        src={detail.icon}
                                        alt=""
                                        className="mt-0.5"
                                    />
                                    {detail.text}
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>

                <ul className="flex gap-3">
                    {socials.map(
                        (social) =>
                            social.href && (
                                <li key={social.label}>
                                    <a
                                        href={social.href}
                                        target="_blank"
                                        rel="noreferrer noopener"
                                        aria-label={social.label}
                                        className="flex h-11 w-11 items-center justify-center rounded-full border border-border bg-white transition hover:border-border-input"
                                    >
                                        <img
                                            src={social.icon}
                                            alt=""
                                            className="h-[22px] w-[22px]"
                                        />
                                    </a>
                                </li>
                            ),
                    )}
                </ul>

                <p className="w-full border-t border-border-input pt-8 text-center text-xs font-medium text-muted">
                    © 2026 Palugada. Unit terverifikasi, layanan terpercaya.
                </p>
            </div>
        </footer>
    );
}
