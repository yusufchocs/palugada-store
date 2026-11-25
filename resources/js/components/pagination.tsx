import Icon from '@/components/icon';
import type { PaginationLink } from '@/types';
import { Link } from '@inertiajs/react';

const item =
    'inline-flex h-9 min-w-9 items-center justify-center gap-1 rounded-full px-2 text-sm font-semibold';

/**
 * Laravel's paginator links: the first is "previous", the last is "next".
 */
export default function Pagination({ links }: { links: PaginationLink[] }) {
    return (
        <nav
            aria-label="Paginasi"
            className="flex flex-wrap items-center justify-center gap-2"
        >
            {links.map((link, position) => {
                const isPrevious = position === 0;
                const isNext = position === links.length - 1;
                const content = isPrevious ? (
                    <>
                        <Icon name="chevron-left" className="h-4 w-4" />
                        <span className="hidden sm:inline">Sebelumnya</span>
                    </>
                ) : isNext ? (
                    <>
                        <span className="hidden sm:inline">Berikutnya</span>
                        <Icon name="chevron-right" className="h-4 w-4" />
                    </>
                ) : (
                    link.label
                );
                const label = isPrevious
                    ? 'Halaman sebelumnya'
                    : isNext
                      ? 'Halaman berikutnya'
                      : undefined;

                if (link.url === null) {
                    return (
                        <span
                            key={`${position}-${link.label}`}
                            className={`${item} text-disabled`}
                        >
                            {content}
                        </span>
                    );
                }

                return (
                    <Link
                        key={`${position}-${link.label}`}
                        href={link.url}
                        preserveState
                        aria-label={label}
                        aria-current={link.active ? 'page' : undefined}
                        className={`${item} ${
                            link.active
                                ? 'bg-primary text-white'
                                : isPrevious || isNext
                                  ? 'text-primary hover:bg-canvas'
                                  : 'text-ink hover:bg-canvas'
                        }`}
                    >
                        {content}
                    </Link>
                );
            })}
        </nav>
    );
}
