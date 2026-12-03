import type { SVGProps } from 'react';

/** The 24px line icons of the design file, drawn in the current text colour. */
const paths = {
    menu: 'M4 7h16M4 12h16M4 17h16',
    cart: 'M3 4h2.5l2 11h10l2.5-8H6.5M9 19.5h.01M17 19.5h.01',
    chart: 'M4 20h16M6 20v-7M12 20V5M18 20v-11',
    user: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 20a8 8 0 0 1 16 0',
    close: 'M6 6l12 12M18 6L6 18',
    'arrow-left': 'M19 12H5M11 18l-6-6 6-6',
    'chevron-left': 'M15 18l-6-6 6-6',
    'chevron-right': 'M9 18l6-6-6-6',
    check: 'M5 12l5 5L20 7',
    grid: 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
    box: 'M12 3l8 4.5v9L12 21l-8-4.5v-9zM4 7.5l8 4.5 8-4.5M12 12v9',
    external: 'M14 5h5v5M19 5l-8 8M18 14v5H5V6h5',
    bookmark: 'M6 4h12v16l-6-4-6 4z',
    tag: 'M4 4h8l8 8-8 8-8-8zM8.5 8.5h.01',
    search: 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4',
    alert: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 8v5M12 16.5h.01',
    lock: 'M6 11h12v9H6zM8.5 11V8a3.5 3.5 0 0 1 7 0v3',
    clock: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5l3.5 2',
    wrench: 'M14.5 6.5a4 4 0 0 0-5.3 4.9L4 16.6V20h3.4l5.2-5.2a4 4 0 0 0 4.9-5.3l-2.8 2.8-2.9-.8-.8-2.9z',
} as const;

export type IconName = keyof typeof paths;

export default function Icon({
    name,
    className = 'h-5 w-5',
    ...props
}: { name: IconName } & SVGProps<SVGSVGElement>) {
    return (
        <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth={1.75}
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className={className}
            {...props}
        >
            <path d={paths[name]} />
        </svg>
    );
}
